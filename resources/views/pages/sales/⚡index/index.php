<?php

use App\Actions\Sales\CreateSaleAction;
use App\Enums\CommissionStatus;
use App\Enums\PropertyStatus;
use App\Enums\RecordStatus;
use App\Enums\ReportType;
use App\Enums\SaleStatus;
use App\Exceptions\SaleRuleViolation;
use App\Models\Commission;
use App\Models\Lead;
use App\Models\Property;
use App\Models\Sale;
use App\Models\User;
use App\Support\Reports\ExportsModuleReports;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Flux\Flux;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

new #[Title('Ventas')] class extends Component
{
    use ExportsModuleReports;

    private const PAGE_SIZE = 8;

    #[Url]
    public string $status = '';

    #[Url]
    public string $search = '';

    #[Url]
    public string $dateFrom = '';

    #[Url]
    public string $dateTo = '';

    #[Url]
    public string $assignedUser = '';

    #[Url]
    public string $operationType = '';

    #[Url]
    public int $page = 1;

    public bool $showForm = false;

    public ?int $selectedSaleId = null;

    public array $form = [];

    public function mount(): void
    {
        Gate::authorize('viewAny', Sale::class);
        Auth::user()->loadMissing('role');
        $this->dateFrom = now()->startOfMonth()->toDateString();
        $this->dateTo = now()->toDateString();
        $this->resetForm();
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['status', 'search', 'dateFrom', 'dateTo', 'assignedUser', 'operationType'], true)) {
            $this->page = 1;
        }
    }

    public function resetFilters(): void
    {
        $this->status = '';
        $this->search = '';
        $this->dateFrom = now()->startOfMonth()->toDateString();
        $this->dateTo = now()->toDateString();
        $this->assignedUser = '';
        $this->operationType = '';
        $this->page = 1;
    }

    public function goToPage(int $page): void
    {
        $this->page = max(1, min($page, $this->totalPages));
    }

    public function resetForm(): void
    {
        $this->form = [
            'lead_id' => null,
            'property_id' => null,
            'advisor_user_id' => Auth::id(),
            'price' => null,
            'currency' => 'PEN',
            'sold_at' => now()->format('Y-m-d\TH:i'),
            'commission_percentage' => 3,
            'notes' => '',
        ];
    }

    public function create(): void
    {
        Gate::authorize('create', Sale::class);
        $this->resetForm();
        $this->showForm = true;
    }

    public function closeForm(): void
    {
        $this->showForm = false;
        $this->resetForm();
        $this->resetValidation();
    }

    public function save(CreateSaleAction $createSale): void
    {
        Gate::authorize('create', Sale::class);

        $validated = $this->validate([
            'form.lead_id' => ['required', 'integer', 'exists:leads,id'],
            'form.property_id' => ['nullable', 'integer', 'exists:properties,id'],
            'form.advisor_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'form.price' => ['nullable', 'numeric', 'min:0'],
            'form.currency' => ['required', 'in:PEN,USD'],
            'form.sold_at' => ['required', 'date'],
            'form.commission_percentage' => ['required', 'numeric', 'min:0', 'max:100'],
            'form.notes' => ['nullable', 'string', 'max:1000'],
        ])['form'];

        $lead = Lead::query()->findOrFail((int) $validated['lead_id']);
        Gate::authorize('view', $lead);

        if ($validated['property_id']) {
            $property = Property::query()->findOrFail((int) $validated['property_id']);
            Gate::authorize('view', $property);
        }

        $advisorUserId = $validated['advisor_user_id'] !== null
            ? (int) $validated['advisor_user_id']
            : (int) ($lead->assigned_user_id ?: Auth::id());

        abort_unless(Auth::user()->canAssignTo($advisorUserId), 403);

        try {
            $createSale->handle([
                'lead_id' => (int) $validated['lead_id'],
                'property_id' => $validated['property_id'] ? (int) $validated['property_id'] : null,
                'advisor_user_id' => $advisorUserId,
                'price' => $validated['price'],
                'currency' => $validated['currency'],
                'sold_at' => $validated['sold_at'],
                'commission_percentage' => (float) $validated['commission_percentage'],
                'notes' => $validated['notes'] ?: null,
            ], Auth::user());
        } catch (SaleRuleViolation $exception) {
            $this->addError($exception->field, $exception->getMessage());

            return;
        }

        $this->closeForm();
        Flux::toast(variant: 'success', text: 'Venta registrada correctamente.');
    }

    public function openSale(int $saleId): void
    {
        $sale = Sale::query()->findOrFail($saleId);
        Gate::authorize('view', $sale);
        $this->selectedSaleId = $sale->id;
    }

    public function closeSale(): void
    {
        $this->selectedSaleId = null;
    }

    public function approve(int $saleId): void
    {
        $sale = Sale::query()->findOrFail($saleId);
        Gate::authorize('update', $sale);
        $sale->update(['status' => SaleStatus::Approved->value]);
        Flux::toast(variant: 'success', text: 'Venta aprobada.');
    }

    public function cancel(int $saleId): void
    {
        $sale = Sale::query()->with(['property', 'commission'])->findOrFail($saleId);
        Gate::authorize('update', $sale);

        DB::transaction(function () use ($sale): void {
            $sale->update(['status' => SaleStatus::Cancelled->value]);
            $sale->commission?->update(['status' => CommissionStatus::Cancelled->value]);

            $activeSaleExists = $sale->property_id !== null
                && Sale::query()
                    ->where('property_id', $sale->property_id)
                    ->whereNot('status', SaleStatus::Cancelled->value)
                    ->whereKeyNot($sale->id)
                    ->exists();

            if (! $activeSaleExists && $sale->property?->status === PropertyStatus::Sold->value) {
                $sale->property->update(['status' => PropertyStatus::Available->value]);
            }
        });

        Flux::toast(variant: 'success', text: 'Venta cancelada.');
    }

    public function exportSales(string $format = 'csv'): StreamedResponse
    {
        Gate::authorize('viewAny', Sale::class);
        $sales = $this->filteredSalesQuery()->with(['lead', 'property', 'advisor', 'commission'])->latest('sold_at')->limit(5000)->get();

        $rows = $sales->map(fn (Sale $sale): array => [
            $sale->sold_at?->format('d/m/Y H:i'),
            $sale->codeLabel(),
            $sale->lead?->full_name,
            $sale->lead?->phone,
            $sale->property?->title ?? 'Sin propiedad',
            $sale->advisor?->name ?? 'Sin asesor',
            $sale->priceDisplay(),
            $sale->commission?->amountDisplay() ?? '-',
            $sale->statusLabel(),
        ])->all();

        return $this->downloadModuleReport(
            ReportType::Sales,
            'Ventas',
            ['Fecha', 'Código', 'Lead', 'Teléfono', 'Propiedad', 'Asesor', 'Monto', 'Comisión', 'Estado'],
            $rows,
            $format,
            $this->dateFrom ?: null,
            $this->dateTo ?: null,
        );
    }

    #[Computed]
    public function currentRoleLabel(): string
    {
        return Auth::user()->role?->name ?? 'Asesor';
    }

    #[Computed]
    public function sales(): Collection
    {
        return $this->filteredSalesQuery()
            ->with(['lead', 'property.images', 'advisor', 'commission'])
            ->latest('sold_at')
            ->forPage($this->page, self::PAGE_SIZE)
            ->get();
    }

    #[Computed]
    public function saleCount(): int
    {
        return $this->filteredSalesQuery()->count();
    }

    #[Computed]
    public function totalPages(): int
    {
        return max(1, (int) ceil($this->saleCount / self::PAGE_SIZE));
    }

    #[Computed]
    public function pageLinks(): array
    {
        $lastPage = $this->totalPages;
        $start = max(1, min($this->page - 2, $lastPage - 4));

        return range($start, min($lastPage, $start + 4));
    }

    #[Computed]
    public function metrics(): array
    {
        $period = $this->periodSalesQuery();
        $previousStart = $this->periodStart()->copy()->subDays(max(1, $this->periodStart()->diffInDays($this->periodEnd()) + 1));
        $previousEnd = $this->periodStart()->copy()->subSecond();
        $previous = $this->baseSalesQuery()->whereBetween('sold_at', [$previousStart, $previousEnd])->whereNot('status', SaleStatus::Cancelled->value);
        $sales = (clone $period)->count();
        $previousSales = (clone $previous)->count();
        $amount = (float) (clone $period)->sum('price');
        $previousAmount = (float) (clone $previous)->sum('price');
        $commissions = (float) Commission::query()->visibleFor(Auth::user())->whereHas('sale', fn (Builder $query) => $query->whereBetween('sold_at', [$this->periodStart(), $this->periodEnd()])->whereNot('status', SaleStatus::Cancelled->value))->sum('amount');
        $previousCommissions = (float) Commission::query()->visibleFor(Auth::user())->whereHas('sale', fn (Builder $query) => $query->whereBetween('sold_at', [$previousStart, $previousEnd])->whereNot('status', SaleStatus::Cancelled->value))->sum('amount');
        $pending = (clone $period)->where('status', SaleStatus::Registered->value)->count();
        $leadCount = Lead::query()->visibleFor(Auth::user())->whereBetween('created_at', [$this->periodStart(), $this->periodEnd()])->count();
        $conversion = $leadCount > 0 ? round(($sales / $leadCount) * 100, 1) : 0;
        $previousLeadCount = Lead::query()->visibleFor(Auth::user())->whereBetween('created_at', [$previousStart, $previousEnd])->count();
        $previousConversion = $previousLeadCount > 0 ? round(($previousSales / $previousLeadCount) * 100, 1) : 0;

        return [
            ['label' => 'Ventas del periodo', 'value' => number_format($sales), 'change' => $this->percentageChange($sales, $previousSales), 'detail' => 'vs. periodo anterior', 'icon' => 'bi-bar-chart-fill', 'tone' => 'blue'],
            ['label' => 'Monto vendido', 'value' => 'S/ '.number_format($amount, 0), 'change' => $this->percentageChange($amount, $previousAmount), 'detail' => 'vs. periodo anterior', 'icon' => 'bi-cash-stack', 'tone' => 'green'],
            ['label' => 'Comisiones generadas', 'value' => 'S/ '.number_format($commissions, 0), 'change' => $this->percentageChange($commissions, $previousCommissions), 'detail' => 'vs. periodo anterior', 'icon' => 'bi-percent', 'tone' => 'violet'],
            ['label' => 'Pendientes de aprobación', 'value' => number_format($pending), 'change' => $pending.' activas', 'detail' => 'requieren revisión', 'icon' => 'bi-file-earmark-text', 'tone' => 'orange'],
            ['label' => 'Conversión', 'value' => number_format($conversion, 1).'%', 'change' => ($conversion >= $previousConversion ? '+' : '').number_format($conversion - $previousConversion, 1).' pp', 'detail' => 'vs. periodo anterior', 'icon' => 'bi-funnel', 'tone' => 'cyan'],
        ];
    }

    #[Computed]
    public function advisors(): Collection
    {
        $user = Auth::user();

        return User::query()
            ->where('status', RecordStatus::Active->value)
            ->when($user->isSupervisor(), fn (Builder $query) => $query->where(function (Builder $teamQuery) use ($user): void {
                $teamQuery->whereKey($user->id)->orWhere('supervisor_user_id', $user->id);
            }))
            ->when($user->isAsesor(), fn (Builder $query) => $query->whereKey($user->id))
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    #[Computed]
    public function leads(): Collection
    {
        return Lead::query()->visibleFor(Auth::user())->where('status', RecordStatus::Active->value)->orderBy('full_name')->limit(150)->get(['id', 'full_name', 'phone', 'assigned_user_id']);
    }

    #[Computed]
    public function properties(): Collection
    {
        return Property::query()->visibleFor(Auth::user())->whereIn('status', [PropertyStatus::Available->value, PropertyStatus::Reserved->value])->orderBy('title')->limit(150)->get(['id', 'code', 'title', 'district', 'price', 'currency', 'operation_type', 'assigned_user_id']);
    }

    #[Computed]
    public function selectedLead(): ?Lead
    {
        return $this->form['lead_id'] ? Lead::query()->visibleFor(Auth::user())->find($this->form['lead_id']) : null;
    }

    #[Computed]
    public function selectedProperty(): ?Property
    {
        return $this->form['property_id'] ? Property::query()->visibleFor(Auth::user())->find($this->form['property_id']) : null;
    }

    #[Computed]
    public function selectedSale(): ?Sale
    {
        if ($this->selectedSaleId === null) {
            return null;
        }

        return $this->baseSalesQuery()->with(['lead', 'property', 'advisor', 'commission'])->find($this->selectedSaleId);
    }

    #[Computed]
    public function recentSales(): Collection
    {
        return $this->baseSalesQuery()->with(['lead', 'advisor', 'commission'])->latest('updated_at')->limit(5)->get();
    }

    #[Computed]
    public function commissionRanking(): Collection
    {
        $commissions = Commission::query()
            ->visibleFor(Auth::user())
            ->whereHas('sale', fn (Builder $query) => $query->whereBetween('sold_at', [$this->periodStart(), $this->periodEnd()])->whereNot('status', SaleStatus::Cancelled->value))
            ->with('advisor:id,name')
            ->get();

        return $commissions->groupBy('advisor_user_id')->map(function (Collection $items): array {
            return ['name' => $items->first()->advisor?->name ?? 'Sin asesor', 'amount' => (float) $items->sum('amount')];
        })->sortByDesc('amount')->values()->take(6);
    }

    #[Computed]
    public function alerts(): array
    {
        $period = $this->periodSalesQuery();
        $pending = (clone $period)->where('status', SaleStatus::Registered->value)->count();
        $commissionPending = Commission::query()->visibleFor(Auth::user())->where('status', CommissionStatus::Pending->value)->whereHas('sale', fn (Builder $query) => $query->whereNot('status', SaleStatus::Cancelled->value))->count();

        return [
            ['label' => 'Ventas pendientes de aprobación', 'description' => 'Requieren revisión administrativa', 'value' => $pending, 'icon' => 'bi-file-earmark-text', 'tone' => 'red'],
            ['label' => 'Comisiones por liquidar', 'description' => 'Ventas con comisión pendiente', 'value' => $commissionPending, 'icon' => 'bi-cash-coin', 'tone' => 'amber'],
            ['label' => 'Ventas en revisión', 'description' => 'Cierres registrados en el periodo', 'value' => (clone $period)->where('status', SaleStatus::Registered->value)->count(), 'icon' => 'bi-pencil-square', 'tone' => 'blue'],
        ];
    }

    public function statusClass(string $status): string
    {
        return match ($status) {
            SaleStatus::Approved->value => 'is-approved',
            SaleStatus::Cancelled->value => 'is-cancelled',
            default => 'is-registered',
        };
    }

    public function avatarTone(int $id): string
    {
        return ['blue', 'green', 'violet', 'orange', 'cyan'][$id % 5];
    }

    public function personInitials(?string $name): string
    {
        return collect(explode(' ', trim((string) $name)))
            ->filter()
            ->take(2)
            ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
            ->join('');
    }

    public function percentWidth(float $amount): int
    {
        $max = (float) ($this->commissionRanking->max('amount') ?: 1);

        return max(4, min(100, (int) round(($amount / $max) * 100)));
    }

    public function saleDateLabel(?CarbonInterface $date): string
    {
        return $date?->format('d/m/Y') ?? '-';
    }

    private function baseSalesQuery(): Builder
    {
        return Sale::query()->visibleFor(Auth::user());
    }

    private function periodSalesQuery(): Builder
    {
        return $this->baseSalesQuery()->whereBetween('sold_at', [$this->periodStart(), $this->periodEnd()])->whereNot('status', SaleStatus::Cancelled->value);
    }

    private function filteredSalesQuery(): Builder
    {
        return $this->baseSalesQuery()
            ->when($this->status !== '', fn (Builder $query) => $query->where('status', $this->status))
            ->when($this->validDate($this->dateFrom) !== null, fn (Builder $query) => $query->whereDate('sold_at', '>=', $this->dateFrom))
            ->when($this->validDate($this->dateTo) !== null, fn (Builder $query) => $query->whereDate('sold_at', '<=', $this->dateTo))
            ->when($this->assignedUser !== '', fn (Builder $query) => $query->where('advisor_user_id', (int) $this->assignedUser))
            ->when($this->operationType !== '', fn (Builder $query) => $query->whereHas('property', fn (Builder $propertyQuery) => $propertyQuery->where('operation_type', $this->operationType)))
            ->when(trim($this->search) !== '', function (Builder $query): void {
                $search = trim($this->search);
                $query->where(function (Builder $searchQuery) use ($search): void {
                    $searchQuery->whereHas('lead', fn (Builder $leadQuery) => $leadQuery->where('full_name', 'like', '%'.$search.'%')->orWhere('phone', 'like', '%'.$search.'%')->orWhere('email', 'like', '%'.$search.'%'))
                        ->orWhereHas('property', fn (Builder $propertyQuery) => $propertyQuery->where('title', 'like', '%'.$search.'%')->orWhere('code', 'like', '%'.$search.'%'))
                        ->orWhereHas('advisor', fn (Builder $advisorQuery) => $advisorQuery->where('name', 'like', '%'.$search.'%'));
                });
            });
    }

    private function periodStart(): CarbonInterface
    {
        return Carbon::parse($this->validDate($this->dateFrom) ?? now()->startOfMonth()->toDateString())->startOfDay();
    }

    private function periodEnd(): CarbonInterface
    {
        return Carbon::parse($this->validDate($this->dateTo) ?? now()->toDateString())->endOfDay();
    }

    private function validDate(string $value): ?string
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1 ? $value : null;
    }

    private function percentageChange(float|int $current, float|int $previous): string
    {
        if ((float) $previous === 0.0) {
            return $current > 0 ? '+100%' : '+0%';
        }

        $change = (($current - $previous) / $previous) * 100;

        return ($change >= 0 ? '+' : '').number_format($change, 1).'%';
    }
};
