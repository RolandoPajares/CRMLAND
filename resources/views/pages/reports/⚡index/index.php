<?php

use App\Enums\ReportFormat;
use App\Enums\ReportType;
use App\Enums\ReservationStatus;
use App\Enums\SaleStatus;
use App\Models\Commission;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\LeadSource;
use App\Models\LeadStatus;
use App\Models\Property;
use App\Models\Reservation;
use App\Models\Sale;
use App\Models\User;
use App\Support\Reports\ReportDocument;
use App\Support\Reports\ReportExporter;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

new #[Title('Reportes')] class extends Component
{
    public string $from = '';

    public string $to = '';

    public bool $showReportBuilder = false;

    public bool $reportReady = false;

    public string $advisorSearch = '';

    public string $reportType = 'resumen';

    public string $activeReportType = 'resumen';

    public string $groupBy = 'monthly';

    public function mount(): void
    {
        Gate::authorize('reports.view');
        $this->from = now()->startOfMonth()->format('Y-m-d');
        $this->to = now()->format('Y-m-d');
    }

    /** @return array<string, list<string>> */
    protected function rules(): array
    {
        return [
            'from' => ['required', 'date_format:Y-m-d'],
            'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from'],
            'reportType' => ['required', Rule::enum(ReportType::class)],
            'groupBy' => ['required', Rule::in(['daily', 'weekly', 'monthly'])],
        ];
    }

    /** @return array<string, string> */
    protected function messages(): array
    {
        return [
            'from.required' => 'Selecciona la fecha inicial.',
            'to.required' => 'Selecciona la fecha final.',
            'from.date_format' => 'La fecha inicial no es valida.',
            'to.date_format' => 'La fecha final no es valida.',
            'to.after_or_equal' => 'La fecha final debe ser igual o posterior a la inicial.',
        ];
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['from', 'to', 'reportType', 'groupBy'], true)) {
            $this->reportReady = false;
        }

        if (in_array($property, ['from', 'to'], true)) {
            $this->validate();
        }
    }

    public function openReportBuilder(): void
    {
        Gate::authorize('reports.view');
        $this->showReportBuilder = true;
        $this->reportReady = false;
    }

    public function closeReportBuilder(): void
    {
        $this->showReportBuilder = false;
        $this->reportReady = false;
    }

    public function toggleReportBuilder(): void
    {
        Gate::authorize('reports.view');

        if ($this->showReportBuilder) {
            $this->showDashboard();

            return;
        }

        $this->openReportBuilder();
    }

    public function setPeriod(string $period): void
    {
        Gate::authorize('reports.view');

        $today = CarbonImmutable::today();

        [$from, $to] = match ($period) {
            'today' => [$today, $today],
            'week' => [$today->startOfWeek(), $today],
            'month' => [$today->startOfMonth(), $today],
            'quarter' => [$today->startOfMonth()->subMonths(2), $today],
            'semester' => [$today->startOfMonth()->subMonths(5), $today],
            'year' => [$today->startOfYear(), $today],
            'all' => [$this->earliestReportDate(Auth::user()), $today],
            default => [$today->startOfMonth(), $today],
        };

        $this->from = $from->format('Y-m-d');
        $this->to = $to->format('Y-m-d');
        $this->reportReady = false;
        $this->resetValidation(['from', 'to']);
    }

    public function generateReport(): void
    {
        Gate::authorize('reports.view');
        $this->validate();
        $this->activeReportType = $this->reportType;
        $this->showReportBuilder = true;
        $this->reportReady = true;
    }

    public function showDashboard(): void
    {
        Gate::authorize('reports.view');
        $this->showReportBuilder = false;
        $this->reportReady = false;
    }

    public function exportReport(string $report, string $format): StreamedResponse
    {
        Gate::authorize('reports.view');
        $this->validate();
        Validator::make(compact('report', 'format'), [
            'report' => ['required', Rule::enum(ReportType::class)],
            'format' => ['required', Rule::enum(ReportFormat::class)],
        ])->validate();

        $type = ReportType::from($report);
        $this->activeReportType = $type->value;
        $user = Auth::user();
        $rows = match ($type) {
            ReportType::Summary => [
                ['Leads nuevos', $this->stats['leads'], 'Registros'],
                ['Propiedades visibles', $this->stats['properties'], 'Registros'],
                ['Seguimientos pendientes', $this->stats['followups_pending'], 'Registros'],
                ['Ventas', $this->stats['sales'], 'Registros'],
                ['Monto vendido', (float) $this->stats['sales_amount'], 'PEN'],
                ['Comisiones pendientes', (float) $this->stats['commissions_pending'], 'PEN'],
            ],
            ReportType::Pipeline => $this->pipeline->map(fn (array $item): array => [$item['name'], $item['count']])->all(),
            ReportType::Sources => $this->sources->map(fn (array $item): array => [$item['name'], $item['count']])->all(),
            default => $this->reportRows,
        };

        return app(ReportExporter::class)->download(new ReportDocument(
            type: $type,
            rows: $rows,
            from: $this->from,
            to: $this->to,
            scope: match (true) {
                $user->isAdministrador() => 'Todos los registros',
                $user->isSupervisor() => 'Equipo a cargo',
                default => 'Mis registros',
            },
            author: $user->name,
            generatedAt: CarbonImmutable::now('America/Lima'),
        ), ReportFormat::from($format));
    }

    #[Computed]
    public function stats(): array
    {
        $from = $this->from.' 00:00:00';
        $to = $this->to.' 23:59:59';
        $user = Auth::user();

        return [
            'leads' => Lead::query()->visibleFor($user)->whereBetween('entered_at', [$from, $to])->count(),
            'properties' => Property::query()->visibleFor($user)->count(),
            'followups_pending' => FollowUp::query()->visibleFor($user)->where('status', 'PENDING')->count(),
            'sales' => Sale::query()->visibleFor($user)->whereBetween('sold_at', [$from, $to])->whereNot('status', SaleStatus::Cancelled->value)->count(),
            'sales_amount' => Sale::query()->visibleFor($user)->whereBetween('sold_at', [$from, $to])->whereNot('status', SaleStatus::Cancelled->value)->sum('price'),
            'commissions_pending' => Commission::query()->visibleFor($user)->where('status', 'PENDING')->sum('amount'),
            'reservations_active' => Reservation::query()->visibleFor($user)
                ->where('status', ReservationStatus::Active->value)
                ->whereBetween('reserved_at', [$from, $to])
                ->count(),
            'sales_closed' => Sale::query()->visibleFor($user)
                ->whereBetween('sold_at', [$from, $to])
                ->whereNot('status', SaleStatus::Cancelled->value)
                ->count(),
            'commissions_generated' => Commission::query()->visibleFor($user)
                ->whereHas('sale', fn (Builder $query): Builder => $query
                    ->whereBetween('sold_at', [$from, $to])
                    ->whereNot('status', SaleStatus::Cancelled->value))
                ->sum('amount'),
            'conversion' => $this->conversionRate(
                Lead::query()->visibleFor($user)->whereBetween('entered_at', [$from, $to])->count(),
                Sale::query()->visibleFor($user)->whereBetween('sold_at', [$from, $to])->whereNot('status', SaleStatus::Cancelled->value)->count(),
            ),
        ];
    }

    #[Computed]
    public function dashboardStats(): array
    {
        $current = $this->periodMetrics($this->dateRange());
        $currentFrom = CarbonImmutable::parse($this->from)->startOfDay();
        $currentTo = CarbonImmutable::parse($this->to)->endOfDay();
        $days = $currentFrom->diffInDays($currentTo) + 1;
        $previousTo = $currentFrom->subDay()->endOfDay();
        $previousFrom = $previousTo->subDays($days - 1)->startOfDay();
        $previous = $this->periodMetrics([$previousFrom->format('Y-m-d H:i:s'), $previousTo->format('Y-m-d H:i:s')]);

        return [
            ...$current,
            'changes' => collect($current)
                ->mapWithKeys(fn (int|float $value, string $key): array => [$key => $this->percentageChange($value, $previous[$key])])
                ->all(),
        ];
    }

    #[Computed]
    public function salesEvolution(): Collection
    {
        $from = CarbonImmutable::parse($this->from)->startOfDay();
        $to = CarbonImmutable::parse($this->to)->endOfDay();
        $bucketType = $this->groupBy;
        $cursor = match ($bucketType) {
            'weekly' => $from->startOfWeek(),
            'monthly' => $from->startOfMonth(),
            default => $from,
        };
        $buckets = [];

        while ($cursor->lessThanOrEqualTo($to)) {
            $key = match ($bucketType) {
                'weekly' => $cursor->format('o-W'),
                'monthly' => $cursor->format('Y-m'),
                default => $cursor->format('Y-m-d'),
            };
            $buckets[$key] = [
                'label' => match ($bucketType) {
                    'weekly' => 'Sem '.$cursor->format('d/m'),
                    'monthly' => ucfirst($cursor->locale('es')->isoFormat('MMM YY')),
                    default => $cursor->format('d M'),
                },
                'sales' => 0,
                'amount' => 0.0,
            ];
            $cursor = match ($bucketType) {
                'weekly' => $cursor->addWeek(),
                'monthly' => $cursor->addMonth(),
                default => $cursor->addDay(),
            };
        }

        Sale::query()
            ->visibleFor(Auth::user())
            ->whereBetween('sold_at', [$from, $to])
            ->whereNot('status', SaleStatus::Cancelled->value)
            ->get(['sold_at', 'price'])
            ->each(function (Sale $sale) use (&$buckets, $bucketType): void {
                $date = CarbonImmutable::parse($sale->sold_at);
                $key = match ($bucketType) {
                    'weekly' => $date->startOfWeek()->format('o-W'),
                    'monthly' => $date->format('Y-m'),
                    default => $date->format('Y-m-d'),
                };

                if (isset($buckets[$key])) {
                    $buckets[$key]['sales']++;
                    $buckets[$key]['amount'] += (float) $sale->price;
                }
            });

        return collect(array_values($buckets))->take(-12)->values();
    }

    #[Computed]
    public function advisorPerformance(): Collection
    {
        $user = Auth::user();
        $users = $this->reportUsers();
        $range = $this->dateRange();
        $sales = Sale::query()
            ->visibleFor($user)
            ->whereBetween('sold_at', $range)
            ->whereNot('status', SaleStatus::Cancelled->value)
            ->selectRaw('advisor_user_id, COUNT(*) as sales_count, SUM(price) as sales_amount')
            ->groupBy('advisor_user_id')
            ->get()
            ->keyBy('advisor_user_id');
        $leads = Lead::query()
            ->visibleFor($user)
            ->whereBetween('entered_at', $range)
            ->selectRaw('assigned_user_id, COUNT(*) as lead_count')
            ->groupBy('assigned_user_id')
            ->get()
            ->keyBy('assigned_user_id');
        $reservations = Reservation::query()
            ->visibleFor($user)
            ->whereBetween('reserved_at', $range)
            ->selectRaw('user_id, COUNT(*) as reservation_count')
            ->groupBy('user_id')
            ->get()
            ->keyBy('user_id');
        $commissions = Commission::query()
            ->visibleFor($user)
            ->whereHas('sale', fn (Builder $query): Builder => $query
                ->whereBetween('sold_at', $range)
                ->whereNot('status', SaleStatus::Cancelled->value))
            ->selectRaw('advisor_user_id, SUM(amount) as commission_amount')
            ->groupBy('advisor_user_id')
            ->get()
            ->keyBy('advisor_user_id');

        return $users
            ->map(function (User $advisor) use ($sales, $leads, $reservations, $commissions): array {
                $sale = $sales->get($advisor->id);
                $leadCount = (int) ($leads->get($advisor->id)?->lead_count ?? 0);
                $salesCount = (int) ($sale?->sales_count ?? 0);

                return [
                    'id' => $advisor->id,
                    'name' => $advisor->name,
                    'initials' => $advisor->initials(),
                    'leads' => $leadCount,
                    'reservations' => (int) ($reservations->get($advisor->id)?->reservation_count ?? 0),
                    'sales' => $salesCount,
                    'sales_amount' => (float) ($sale?->sales_amount ?? 0),
                    'conversion' => $this->conversionRate($leadCount, $salesCount),
                    'commission' => (float) ($commissions->get($advisor->id)?->commission_amount ?? 0),
                    'status' => $advisor->status,
                ];
            })
            ->filter(fn (array $advisor): bool => $this->advisorSearch === '' || str_contains(strtolower($advisor['name']), strtolower($this->advisorSearch)))
            ->values();
    }

    /** @return array<string, string> */
    public function reportRoleCopy(): array
    {
        $user = Auth::user();

        return match (true) {
            $user->isAdministrador() => [
                'title' => 'Resumen general',
                'description' => 'Indicadores clave de tu desempeno comercial y administrativo.',
                'scope' => 'Vista global del negocio',
            ],
            $user->isSupervisor() => [
                'title' => 'Resumen de mi equipo',
                'description' => 'Supervisa el avance comercial y el rendimiento de tus asesores.',
                'scope' => 'Equipo a cargo',
            ],
            default => [
                'title' => 'Mi desempeno',
                'description' => 'Consulta tus oportunidades, reservas, ventas y comisiones.',
                'scope' => 'Mis registros',
            ],
        };
    }

    #[Computed]
    public function pipeline(): Collection
    {
        return LeadStatus::query()
            ->where('status', 'active')
            ->withCount(['leads' => fn (Builder $query): Builder => $query
                ->visibleFor(Auth::user())
                ->whereBetween('entered_at', [$this->from.' 00:00:00', $this->to.' 23:59:59'])])
            ->orderBy('sort_order')
            ->get()
            ->map(function (LeadStatus $status): array {
                return [
                    'name' => $status->name,
                    'color' => $status->color,
                    'count' => $status->leads_count,
                ];
            });
    }

    #[Computed]
    public function sources(): Collection
    {
        return LeadSource::query()
            ->where('status', 'active')
            ->withCount(['leads' => fn (Builder $query): Builder => $query
                ->visibleFor(Auth::user())
                ->whereBetween('entered_at', [$this->from.' 00:00:00', $this->to.' 23:59:59'])])
            ->orderBy('name')
            ->get()
            ->map(function (LeadSource $source): array {
                return [
                    'name' => $source->name,
                    'count' => $source->leads_count,
                ];
            })
            ->filter(fn (array $item): bool => $item['count'] > 0)
            ->values();
    }

    #[Computed]
    public function selectedReport(): ReportType
    {
        return ReportType::from($this->activeReportType);
    }

    /** @return list<list<string|int|float>> */
    #[Computed]
    public function reportRows(): array
    {
        return match ($this->selectedReport) {
            ReportType::Summary => [
                ['Leads nuevos', $this->stats['leads'], 'Registros'],
                ['Propiedades visibles', $this->stats['properties'], 'Registros'],
                ['Seguimientos pendientes', $this->stats['followups_pending'], 'Registros'],
                ['Ventas', $this->stats['sales'], 'Registros'],
                ['Monto vendido', (float) $this->stats['sales_amount'], 'PEN'],
                ['Comisiones pendientes', (float) $this->stats['commissions_pending'], 'PEN'],
            ],
            ReportType::Pipeline => $this->pipeline->map(fn (array $item): array => [$item['name'], $item['count']])->all(),
            ReportType::Sources => $this->sources->map(fn (array $item): array => [$item['name'], $item['count']])->all(),
            ReportType::Sales => $this->salesReportRows(),
            ReportType::Commissions => $this->commissionReportRows(),
            ReportType::Properties => $this->propertyReportRows(),
            ReportType::SoldProperties => $this->soldPropertyReportRows(),
            ReportType::Leads => $this->leadReportRows(),
            ReportType::FollowUps => $this->followUpReportRows(),
        };
    }

    #[Computed]
    public function timeline(): Collection
    {
        if (! $this->reportReady) {
            return collect();
        }

        $buckets = $this->timelineBuckets();
        $range = $this->dateRange();
        $user = Auth::user();
        $addEvent = function (CarbonInterface|string $date, string $metric, float $amount = 1) use (&$buckets): void {
            $key = $this->timelineKey(CarbonImmutable::parse($date));

            if (isset($buckets[$key])) {
                $buckets[$key][$metric] += $amount;
            }
        };

        $leadDate = $this->dateExpression('entered_at');
        Lead::query()
            ->visibleFor($user)
            ->whereBetween('entered_at', $range)
            ->selectRaw("{$leadDate} AS event_date, COUNT(*) AS total")
            ->groupByRaw($leadDate)
            ->get()
            ->each(function (object $event) use ($addEvent): void {
                $addEvent((string) $event->event_date, 'leads', (float) $event->total);
            });

        $propertyDate = $this->dateExpression('created_at');
        Property::query()
            ->visibleFor($user)
            ->whereBetween('created_at', $range)
            ->selectRaw("{$propertyDate} AS event_date, COUNT(*) AS total")
            ->groupByRaw($propertyDate)
            ->get()
            ->each(function (object $event) use ($addEvent): void {
                $addEvent((string) $event->event_date, 'properties', (float) $event->total);
            });

        $saleDate = $this->dateExpression('sold_at');
        Sale::query()
            ->visibleFor($user)
            ->whereBetween('sold_at', $range)
            ->whereNot('status', SaleStatus::Cancelled->value)
            ->selectRaw("{$saleDate} AS event_date, COUNT(*) AS total, SUM(price) AS sales_amount, SUM(CASE WHEN property_id IS NOT NULL THEN 1 ELSE 0 END) AS sold_properties")
            ->groupByRaw($saleDate)
            ->get()
            ->each(function (object $event) use ($addEvent): void {
                $addEvent((string) $event->event_date, 'sales', (float) $event->total);
                $addEvent((string) $event->event_date, 'sales_amount', (float) $event->sales_amount);
                $addEvent((string) $event->event_date, 'sold_properties', (float) $event->sold_properties);
            });

        $saleRange = Sale::query()
            ->whereBetween('sold_at', $range)
            ->whereNot('status', SaleStatus::Cancelled->value)
            ->select(['id', 'sold_at']);
        $commissionDate = $this->dateExpression('timeline_sales.sold_at');
        Commission::query()
            ->visibleFor($user)
            ->joinSub($saleRange, 'timeline_sales', fn ($join) => $join->on('timeline_sales.id', '=', 'commissions.sale_id'))
            ->selectRaw("{$commissionDate} AS event_date, SUM(commissions.amount) AS total")
            ->groupByRaw($commissionDate)
            ->get()
            ->each(function (object $event) use ($addEvent): void {
                $addEvent((string) $event->event_date, 'commissions', (float) $event->total);
            });

        $followUpDate = $this->dateExpression('scheduled_at');
        FollowUp::query()
            ->visibleFor($user)
            ->whereBetween('scheduled_at', $range)
            ->selectRaw("{$followUpDate} AS event_date, COUNT(*) AS total")
            ->groupByRaw($followUpDate)
            ->get()
            ->each(function (object $event) use ($addEvent): void {
                $addEvent((string) $event->event_date, 'followups', (float) $event->total);
            });

        return collect(array_values($buckets));
    }

    /** @return list<list<string|int|float>> */
    private function salesReportRows(): array
    {
        return Sale::query()
            ->visibleFor(Auth::user())
            ->with(['lead', 'property', 'advisor'])
            ->whereBetween('sold_at', $this->dateRange())
            ->whereNot('status', SaleStatus::Cancelled->value)
            ->latest('sold_at')
            ->limit(500)
            ->get()
            ->map(fn (Sale $sale): array => [
                $sale->sold_at?->format('d/m/Y H:i') ?? '-',
                $sale->lead?->full_name ?? '-',
                $sale->property?->code ?? '-',
                $sale->property?->title ?? 'Sin propiedad',
                $sale->advisor?->name ?? '-',
                (float) $sale->price,
                $sale->currency,
                $sale->statusLabel(),
            ])->all();
    }

    /** @return list<list<string|int|float>> */
    private function commissionReportRows(): array
    {
        return Commission::query()
            ->visibleFor(Auth::user())
            ->with(['sale.property', 'advisor'])
            ->whereHas('sale', function (Builder $query): void {
                $query
                    ->whereBetween('sold_at', $this->dateRange())
                    ->whereNot('status', SaleStatus::Cancelled->value);
            })
            ->latest()
            ->limit(500)
            ->get()
            ->map(fn (Commission $commission): array => [
                $commission->sale?->sold_at?->format('d/m/Y H:i') ?? '-',
                $commission->sale_id,
                $commission->sale?->property?->title ?? 'Sin propiedad',
                $commission->advisor?->name ?? '-',
                (float) $commission->percentage,
                (float) $commission->amount,
                $commission->currency,
                $commission->statusLabel(),
            ])->all();
    }

    /** @return list<list<string|int|float>> */
    private function propertyReportRows(): array
    {
        return Property::query()
            ->visibleFor(Auth::user())
            ->with(['type', 'assignedUser'])
            ->whereBetween('created_at', $this->dateRange())
            ->latest()
            ->limit(500)
            ->get()
            ->map(fn (Property $property): array => [
                $property->code,
                $property->title,
                $property->type?->name ?? '-',
                $property->district,
                $property->operationLabel(),
                (float) $property->price,
                $property->currency,
                $property->statusLabel(),
                $property->assignedUser?->name ?? '-',
            ])->all();
    }

    /** @return list<list<string|int|float>> */
    private function soldPropertyReportRows(): array
    {
        return Sale::query()
            ->visibleFor(Auth::user())
            ->with(['property.type', 'advisor'])
            ->whereNotNull('property_id')
            ->whereBetween('sold_at', $this->dateRange())
            ->whereNot('status', SaleStatus::Cancelled->value)
            ->latest('sold_at')
            ->limit(500)
            ->get()
            ->map(fn (Sale $sale): array => [
                $sale->sold_at?->format('d/m/Y H:i') ?? '-',
                $sale->property?->code ?? '-',
                $sale->property?->title ?? '-',
                $sale->property?->type?->name ?? '-',
                $sale->property?->district ?? '-',
                (float) $sale->price,
                $sale->currency,
                $sale->advisor?->name ?? '-',
            ])->all();
    }

    /** @return list<list<string|int|float>> */
    private function leadReportRows(): array
    {
        return Lead::query()
            ->visibleFor(Auth::user())
            ->with(['source', 'pipelineStatus', 'assignedUser'])
            ->whereBetween('entered_at', $this->dateRange())
            ->latest('entered_at')
            ->limit(500)
            ->get()
            ->map(fn (Lead $lead): array => [
                $lead->entered_at?->format('d/m/Y H:i') ?? '-',
                $lead->full_name,
                $lead->source?->name ?? '-',
                $lead->pipelineStatus?->name ?? '-',
                $lead->district ?? '-',
                $lead->assignedUser?->name ?? '-',
            ])->all();
    }

    /** @return list<list<string|int|float>> */
    private function followUpReportRows(): array
    {
        return FollowUp::query()
            ->visibleFor(Auth::user())
            ->with(['lead', 'assignedUser'])
            ->whereBetween('scheduled_at', $this->dateRange())
            ->latest('scheduled_at')
            ->limit(500)
            ->get()
            ->map(fn (FollowUp $followUp): array => [
                $followUp->scheduled_at?->format('d/m/Y H:i') ?? '-',
                $followUp->lead?->full_name ?? '-',
                $followUp->type,
                $followUp->priorityLabel(),
                $followUp->statusLabel(),
                $followUp->assignedUser?->name ?? '-',
            ])->all();
    }

    /** @return array{0: string, 1: string} */
    private function dateRange(): array
    {
        return [$this->from.' 00:00:00', $this->to.' 23:59:59'];
    }

    private function dateExpression(string $column): string
    {
        return DB::connection()->getDriverName() === 'sqlsrv'
            ? "CAST({$column} AS DATE)"
            : "DATE({$column})";
    }

    private function earliestReportDate(User $user): CarbonImmutable
    {
        $dates = collect([
            Lead::query()->visibleFor($user)->min('entered_at'),
            Property::query()->visibleFor($user)->min('created_at'),
            Sale::query()->visibleFor($user)->min('sold_at'),
            Reservation::query()->visibleFor($user)->min('reserved_at'),
            FollowUp::query()->visibleFor($user)->min('scheduled_at'),
        ])
            ->filter()
            ->map(fn (mixed $date): CarbonImmutable => CarbonImmutable::parse((string) $date))
            ->sortBy(fn (CarbonImmutable $date): int => $date->getTimestamp());

        return $dates->first() ?? CarbonImmutable::today();
    }

    /** @param array{0: string, 1: string} $range */
    private function periodMetrics(array $range): array
    {
        $user = Auth::user();
        $leadCount = Lead::query()->visibleFor($user)->whereBetween('entered_at', $range)->count();
        $salesCount = Sale::query()
            ->visibleFor($user)
            ->whereBetween('sold_at', $range)
            ->whereNot('status', SaleStatus::Cancelled->value)
            ->count();

        return [
            'leads' => $leadCount,
            'reservations' => Reservation::query()
                ->visibleFor($user)
                ->whereBetween('reserved_at', $range)
                ->where('status', ReservationStatus::Active->value)
                ->count(),
            'sales' => $salesCount,
            'sales_amount' => (float) Sale::query()
                ->visibleFor($user)
                ->whereBetween('sold_at', $range)
                ->whereNot('status', SaleStatus::Cancelled->value)
                ->sum('price'),
            'conversion' => $this->conversionRate($leadCount, $salesCount),
            'commissions' => (float) Commission::query()
                ->visibleFor($user)
                ->whereHas('sale', fn (Builder $query): Builder => $query
                    ->whereBetween('sold_at', $range)
                    ->whereNot('status', SaleStatus::Cancelled->value))
                ->sum('amount'),
        ];
    }

    /** @return Collection<int, User> */
    private function reportUsers(): Collection
    {
        $user = Auth::user();

        return User::query()
            ->where('status', 'active')
            ->when($user->isAdministrador(), fn (Builder $query): Builder => $query->whereHas('role', fn (Builder $query): Builder => $query->where('slug', 'asesor')))
            ->when($user->isSupervisor(), fn (Builder $query): Builder => $query->where(function (Builder $query) use ($user): void {
                $query->whereKey($user->id)->orWhere('supervisor_user_id', $user->id);
            }))
            ->when($user->isAsesor(), fn (Builder $query): Builder => $query->whereKey($user->id))
            ->orderBy('name')
            ->get(['id', 'name', 'status']);
    }

    private function conversionRate(int $leads, int $sales): float
    {
        return $leads > 0 ? round(($sales / $leads) * 100, 1) : 0.0;
    }

    private function percentageChange(int|float $current, int|float $previous): float
    {
        if ((float) $previous === 0.0) {
            return $current > 0 ? 100.0 : 0.0;
        }

        return round((($current - $previous) / $previous) * 100, 1);
    }

    /** @return array<string, array{label: string, leads: int, properties: int, sales: int, sold_properties: int, sales_amount: float, commissions: float, followups: int}> */
    private function timelineBuckets(): array
    {
        $start = CarbonImmutable::parse($this->from)->startOfDay();
        $end = CarbonImmutable::parse($this->to)->endOfDay();
        $cursor = match ($this->groupBy) {
            'weekly' => $start->startOfWeek(),
            'monthly' => $start->startOfMonth(),
            default => $start,
        };
        $buckets = [];

        while ($cursor->lessThanOrEqualTo($end)) {
            $key = $this->timelineKey($cursor);
            $buckets[$key] = [
                'label' => $this->timelineLabel($cursor),
                'leads' => 0,
                'properties' => 0,
                'sales' => 0,
                'sold_properties' => 0,
                'sales_amount' => 0.0,
                'commissions' => 0.0,
                'followups' => 0,
            ];
            $cursor = match ($this->groupBy) {
                'weekly' => $cursor->addWeek(),
                'monthly' => $cursor->addMonth(),
                default => $cursor->addDay(),
            };
        }

        return $buckets;
    }

    private function timelineKey(CarbonImmutable $date): string
    {
        return match ($this->groupBy) {
            'weekly' => $date->startOfWeek()->format('o-W'),
            'monthly' => $date->format('Y-m'),
            default => $date->format('Y-m-d'),
        };
    }

    private function timelineLabel(CarbonImmutable $date): string
    {
        return match ($this->groupBy) {
            'weekly' => 'Semana '.$date->startOfWeek()->format('d/m').' - '.$date->endOfWeek()->format('d/m'),
            'monthly' => ucfirst($date->locale('es')->isoFormat('MMMM YYYY')),
            default => $date->format('d/m/Y'),
        };
    }
};
