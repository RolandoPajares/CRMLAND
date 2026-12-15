<?php

use App\Actions\Leads\CreateLeadAction;
use App\Enums\FollowUpStatus;
use App\Enums\FollowUpType;
use App\Enums\RecordStatus;
use App\Enums\ReportType;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\LeadSource;
use App\Models\LeadStatus;
use App\Models\User;
use App\Support\Reports\ExportsModuleReports;
use Flux\Flux;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

new #[Title('Leads')] class extends Component
{
    use ExportsModuleReports;
    use WithFileUploads;

    private const PAGE_SIZE = 10;

    /** @var string[] */
    private const FILTER_FIELDS = ['search', 'source', 'stage', 'district', 'assignedUser', 'dateFrom', 'dateTo'];

    #[Url]
    public string $search = '';

    #[Url]
    public string $source = '';

    #[Url]
    public string $stage = '';

    #[Url]
    public string $district = '';

    #[Url]
    public string $assignedUser = '';

    #[Url]
    public string $dateFrom = '';

    #[Url]
    public string $dateTo = '';

    #[Url]
    public string $tab = 'all';

    #[Url]
    public int $page = 1;

    #[Url]
    public bool $showForm = false;

    public ?int $editingId = null;

    public array $form = [];

    public bool $showImportModal = false;

    public $importFile = null;

    public string $importSummary = '';

    public function mount(): void
    {
        Gate::authorize('viewAny', Lead::class);

        $user = Auth::user();
        $user->loadMissing('role');

        if ($this->showForm) {
            Gate::authorize('create', Lead::class);
        }

        $this->resetForm();
    }

    public function updated(string $property): void
    {
        if (in_array($property, self::FILTER_FIELDS, true)) {
            $this->page = 1;
        }
    }

    public function setTab(string $tab): void
    {
        if (! array_key_exists($tab, $this->leadTabs)) {
            return;
        }

        $this->tab = $tab;
        $this->page = 1;
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->source = '';
        $this->stage = '';
        $this->district = '';
        $this->assignedUser = '';
        $this->dateFrom = '';
        $this->dateTo = '';
        $this->tab = 'all';
        $this->page = 1;
    }

    public function goToPage(int $page): void
    {
        $this->page = max(1, min($page, $this->totalPages));
    }

    public function resetForm(): void
    {
        $this->editingId = null;
        $this->form = [
            'first_name' => '',
            'last_name' => '',
            'phone' => '',
            'email' => '',
            'source_id' => LeadSource::query()->oldest('id')->value('id'),
            'status_id' => LeadStatus::query()->oldest('sort_order')->value('id'),
            'assigned_user_id' => null,
            'district' => '',
            'property_type' => '',
            'budget_min' => null,
            'budget_max' => null,
            'budget_currency' => 'PEN',
            'notes' => '',
        ];
    }

    public function create(): void
    {
        Gate::authorize('create', Lead::class);
        $this->resetForm();
        $this->showForm = true;
    }

    public function openImport(): void
    {
        Gate::authorize('create', Lead::class);
        $this->resetImport();
        $this->showImportModal = true;
    }

    public function resetImport(): void
    {
        $this->importFile = null;
        $this->importSummary = '';
        $this->resetValidation('importFile');
    }

    public function downloadImportTemplate(): BinaryFileResponse
    {
        Gate::authorize('create', Lead::class);

        $path = tempnam(sys_get_temp_dir(), 'crm-leads-template-');
        abort_unless($path !== false, 500, 'No se pudo preparar la plantilla.');

        $writer = new XlsxWriter;
        $writer->openToFile($path);
        $writer->addRow(Row::fromValues([
            'N.°', 'Nombre completo', 'Correo electrónico', 'Teléfono / WhatsApp',
            'Estado de llamada', '¿Contestó?', 'Interés',
        ]));
        $writer->addRow(Row::fromValues([
            '1', 'Ejemplo Apellido', 'ejemplo@correo.com', '+51999999999',
            'Llamado', 'Contestó', 'Sin evaluar',
        ]));
        $writer->close();

        return response()->download($path, 'plantilla-importacion-leads.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    public function importLeads(CreateLeadAction $createLead): void
    {
        Gate::authorize('create', Lead::class);

        $this->validate([
            'importFile' => ['required', 'file', 'mimes:xlsx,csv,txt', 'max:10240'],
        ], [
            'importFile.required' => 'Selecciona un archivo para importar.',
            'importFile.mimes' => 'El archivo debe ser Excel (.xlsx) o CSV.',
            'importFile.max' => 'El archivo no puede superar los 10 MB.',
        ]);

        $extension = strtolower($this->importFile->getClientOriginalExtension());
        $reader = $extension === 'xlsx' ? new XlsxReader : new CsvReader;
        $reader->open($this->importFile->getRealPath());

        $created = 0;
        $skipped = 0;
        $firstRow = true;
        $processedRows = 0;
        $sourceId = LeadSource::query()->oldest('id')->value('id');
        $statusId = LeadStatus::query()->oldest('sort_order')->value('id');

        abort_unless($sourceId !== null && $statusId !== null, 422, 'La configuración inicial de Leads está incompleta.');

        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $row) {
                    if ($processedRows >= 5000) {
                        break 2;
                    }

                    $processedRows++;
                    $values = array_map(static fn ($value): string => trim((string) $value), $row->toArray());

                    if ($firstRow) {
                        $firstRow = false;

                        continue;
                    }

                    if (count(array_filter($values, static fn (string $value): bool => $value !== '')) === 0) {
                        continue;
                    }

                    $name = trim((string) ($values[1] ?? ''));
                    $email = trim((string) ($values[2] ?? ''));
                    $phone = trim((string) ($values[3] ?? ''));

                    if ($name === '' || $phone === '' || ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false)) {
                        $skipped++;

                        continue;
                    }

                    if (Lead::withTrashed()->where('phone', $phone)->when($email !== '', fn ($query) => $query->orWhere('email', $email))->exists()) {
                        $skipped++;

                        continue;
                    }

                    $nameParts = preg_split('/\s+/', $name, 2) ?: [$name];
                    $createLead->handle([
                        'first_name' => $nameParts[0],
                        'last_name' => $nameParts[1] ?? null,
                        'phone' => $phone,
                        'email' => $email !== '' ? $email : null,
                        'source_id' => $sourceId,
                        'status_id' => $statusId,
                        'assigned_user_id' => null,
                        'notes' => trim(implode(' · ', array_filter([
                            'Importado desde Excel',
                            'Estado de llamada: '.($values[4] ?? ''),
                            '¿Contestó?: '.($values[5] ?? ''),
                            'Interés: '.($values[6] ?? ''),
                        ]))),
                    ], Auth::user());
                    $created++;
                }
            }
        } finally {
            $reader->close();
        }

        $this->importSummary = "Importados: {$created}. Omitidos: {$skipped}.";
        $this->importFile = null;
        $this->page = 1;
        Flux::toast(variant: 'success', text: $this->importSummary);
    }

    public function edit(int $leadId): void
    {
        $lead = Lead::query()->findOrFail($leadId);
        Gate::authorize('update', $lead);

        $this->editingId = $lead->id;
        $this->form = [
            'first_name' => $lead->first_name,
            'last_name' => $lead->last_name,
            'phone' => $lead->phone,
            'email' => $lead->email,
            'source_id' => $lead->source_id,
            'status_id' => $lead->status_id,
            'assigned_user_id' => $lead->assigned_user_id,
            'district' => $lead->district,
            'property_type' => $lead->property_type,
            'budget_min' => $lead->budget_min,
            'budget_max' => $lead->budget_max,
            'budget_currency' => $lead->budget_currency ?: 'PEN',
            'notes' => $lead->notes,
        ];
        $this->showForm = true;
    }

    public function save(CreateLeadAction $createLead): void
    {
        $lead = $this->editingId ? Lead::query()->findOrFail($this->editingId) : null;
        $lead ? Gate::authorize('update', $lead) : Gate::authorize('create', Lead::class);

        $validated = $this->validate([
            'form.first_name' => ['required', 'string', 'max:120'],
            'form.last_name' => ['nullable', 'string', 'max:120'],
            'form.phone' => ['required', 'string', 'max:30', Rule::unique('leads', 'phone')->ignore($this->editingId)],
            'form.email' => ['nullable', 'email', 'max:255', Rule::unique('leads', 'email')->ignore($this->editingId)],
            'form.source_id' => ['required', 'integer', 'exists:lead_sources,id'],
            'form.status_id' => ['required', 'integer', 'exists:lead_statuses,id'],
            'form.assigned_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'form.district' => ['nullable', 'string', 'max:120'],
            'form.property_type' => ['nullable', 'string', 'max:120'],
            'form.budget_min' => ['nullable', 'numeric', 'min:0'],
            'form.budget_max' => ['nullable', 'numeric', 'min:0'],
            'form.budget_currency' => ['required', Rule::in(['PEN', 'USD'])],
            'form.notes' => ['nullable', 'string', 'max:1000'],
        ])['form'];

        $assignedUserId = $validated['assigned_user_id'] !== null ? (int) $validated['assigned_user_id'] : null;
        abort_unless(Auth::user()->canAssignTo($assignedUserId), 403);

        if ($lead instanceof Lead) {
            $validated['full_name'] = trim($validated['first_name'].' '.($validated['last_name'] ?? ''));
            $lead->update($validated);
            Flux::toast(variant: 'success', text: 'Lead actualizado.');
        } else {
            $createLead->handle($validated, Auth::user());
            Flux::toast(variant: 'success', text: 'Lead creado.');
        }

        $this->showForm = false;
        $this->resetForm();
    }

    public function disable(int $leadId): void
    {
        $lead = Lead::query()->findOrFail($leadId);
        Gate::authorize('delete', $lead);
        $lead->update(['status' => RecordStatus::Inactive->value]);
        $lead->delete();
        Flux::toast(variant: 'success', text: 'Lead desactivado.');
    }

    public function exportLeads(string $format = 'csv'): StreamedResponse
    {
        Gate::authorize('viewAny', Lead::class);

        $leads = $this->filteredLeadsQuery()
            ->with(['source', 'pipelineStatus', 'assignedUser'])
            ->latest('entered_at')
            ->limit(5000)
            ->get();

        $rows = $leads->map(fn (Lead $lead): array => [
            $lead->full_name,
            $lead->phone,
            $lead->email,
            $lead->source?->name,
            $lead->pipelineStatus?->name,
            $lead->district,
            $lead->budgetDisplay(),
            $lead->assignedUser?->name ?? 'Sin asignar',
            $lead->entered_at?->format('d/m/Y H:i'),
        ])->all();

        return $this->downloadModuleReport(ReportType::Leads, 'Leads', ['Lead', 'Teléfono', 'Correo', 'Origen', 'Etapa', 'Distrito', 'Presupuesto', 'Asesor', 'Ingreso'], $rows, $format, $this->dateFrom ?: null, $this->dateTo ?: null);
    }

    #[Computed]
    public function currentRoleLabel(): string
    {
        return Auth::user()->role?->name ?? 'Asesor';
    }

    #[Computed]
    public function leadStats(): array
    {
        $query = $this->visibleLeadsQuery();
        $today = now();
        $currentMonthStart = $today->copy()->startOfMonth();
        $currentMonthEnd = $today->copy()->endOfMonth();
        $previousMonthStart = $today->copy()->subMonthNoOverflow()->startOfMonth();
        $previousMonthEnd = $today->copy()->subMonthNoOverflow()->endOfMonth();

        $currentMonthQuery = fn (): Builder => (clone $query)->whereBetween('entered_at', [$currentMonthStart, $currentMonthEnd]);
        $previousMonthQuery = fn (): Builder => (clone $query)->whereBetween('entered_at', [$previousMonthStart, $previousMonthEnd]);
        $qualifiedStatuses = ['appointment', 'negotiation', 'closed_won'];

        $total = (clone $query)->count();
        $currentMonthTotal = $currentMonthQuery()->count();
        $previousMonthTotal = $previousMonthQuery()->count();
        $newToday = (clone $query)->whereDate('entered_at', $today)->count();
        $newYesterday = (clone $query)->whereDate('entered_at', $today->copy()->subDay())->count();
        $followUp = (clone $query)->whereHas('pipelineStatus', fn (Builder $statusQuery) => $statusQuery->where('slug', 'follow_up'))->count();
        $qualified = (clone $query)->whereHas('pipelineStatus', fn (Builder $statusQuery) => $statusQuery->whereIn('slug', $qualifiedStatuses))->count();
        $won = (clone $query)->whereHas('pipelineStatus', fn (Builder $statusQuery) => $statusQuery->where('slug', 'closed_won'))->count();
        $currentMonthWon = $currentMonthQuery()->whereHas('pipelineStatus', fn (Builder $statusQuery) => $statusQuery->where('slug', 'closed_won'))->count();
        $previousMonthWon = $previousMonthQuery()->whereHas('pipelineStatus', fn (Builder $statusQuery) => $statusQuery->where('slug', 'closed_won'))->count();

        return [
            ['key' => 'total', 'label' => 'Leads totales', 'value' => number_format($total), 'change' => $this->percentageChange($currentMonthTotal, $previousMonthTotal), 'comparison' => 'vs. mes anterior', 'icon' => 'bi-people', 'tone' => 'blue'],
            ['key' => 'today', 'label' => 'Nuevos hoy', 'value' => number_format($newToday), 'change' => $this->percentageChange($newToday, $newYesterday), 'comparison' => 'desde ayer', 'icon' => 'bi-plus-lg', 'tone' => 'cyan'],
            ['key' => 'follow-up', 'label' => 'En seguimiento', 'value' => number_format($followUp), 'change' => $this->percentageChange($followUp, $total), 'comparison' => 'leads activos', 'icon' => 'bi-clock', 'tone' => 'amber'],
            ['key' => 'qualified', 'label' => 'Calificados', 'value' => number_format($qualified), 'change' => $this->percentageChange($qualified, $total), 'comparison' => 'oportunidades', 'icon' => 'bi-check-circle', 'tone' => 'green'],
            ['key' => 'conversion', 'label' => 'Conversión', 'value' => $total > 0 ? number_format(($won / $total) * 100, 1).'%' : '0.0%', 'change' => $this->percentageChange($currentMonthWon, $previousMonthWon), 'comparison' => 'leads a clientes', 'icon' => 'bi-bar-chart', 'tone' => 'indigo'],
        ];
    }

    #[Computed]
    public function leadTabs(): array
    {
        $query = $this->visibleLeadsQuery();
        $qualifiedStatuses = ['appointment', 'negotiation', 'closed_won'];

        return [
            'all' => ['label' => 'Todos', 'count' => (clone $query)->count(), 'icon' => 'bi-people'],
            'assigned' => ['label' => 'Asignados', 'count' => (clone $query)->whereNotNull('assigned_user_id')->count(), 'icon' => 'bi-person-check'],
            'unassigned' => ['label' => 'Sin asignar', 'count' => (clone $query)->whereNull('assigned_user_id')->count(), 'icon' => 'bi-person'],
            'qualified' => ['label' => 'Calificados', 'count' => (clone $query)->whereHas('pipelineStatus', fn (Builder $statusQuery) => $statusQuery->whereIn('slug', $qualifiedStatuses))->count(), 'icon' => 'bi-check-circle'],
        ];
    }

    #[Computed]
    public function leadCount(): int
    {
        return $this->filteredLeadsQuery()->count();
    }

    #[Computed]
    public function totalPages(): int
    {
        return max(1, (int) ceil($this->leadCount / self::PAGE_SIZE));
    }

    #[Computed]
    public function pageLinks(): array
    {
        $lastPage = $this->totalPages;
        $start = max(1, min($this->page - 2, $lastPage - 4));
        $end = min($lastPage, $start + 4);

        return range($start, $end);
    }

    #[Computed]
    public function leads(): Collection
    {
        return $this->filteredLeadsQuery()
            ->with(['source', 'pipelineStatus', 'assignedUser'])
            ->latest('entered_at')
            ->forPage($this->page, self::PAGE_SIZE)
            ->get();
    }

    #[Computed]
    public function sources(): Collection
    {
        return LeadSource::query()->where('status', RecordStatus::Active->value)->orderBy('name')->get();
    }

    #[Computed]
    public function statuses(): Collection
    {
        return LeadStatus::query()->where('status', RecordStatus::Active->value)->orderBy('sort_order')->get();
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
    public function highlights(): array
    {
        $today = now();
        $query = $this->visibleLeadsQuery();
        $followUpQuery = FollowUp::query()
            ->visibleFor(Auth::user())
            ->where('status', FollowUpStatus::Pending->value)
            ->whereHas('lead', fn (Builder $leadQuery) => $leadQuery->where('status', RecordStatus::Active->value));

        return [
            ['label' => 'Contactar hoy', 'description' => 'Leads con actividad pendiente', 'value' => (clone $query)->whereDate('next_follow_up_at', $today)->count(), 'icon' => 'bi-telephone', 'tone' => 'danger'],
            ['label' => 'Sin asignar', 'description' => 'Requieren un asesor', 'value' => (clone $query)->whereNull('assigned_user_id')->count(), 'icon' => 'bi-person-plus', 'tone' => 'amber'],
            ['label' => 'Visitas hoy', 'description' => 'Revisar en el calendario', 'value' => (clone $followUpQuery)->where('type', FollowUpType::Visit->value)->whereDate('scheduled_at', $today)->count(), 'icon' => 'bi-calendar-check', 'tone' => 'green'],
        ];
    }

    #[Computed]
    public function recentActivities(): Collection
    {
        return LeadActivity::query()
            ->whereHas('lead', fn (Builder $query) => $query->visibleFor(Auth::user()))
            ->with(['lead:id,full_name', 'user:id,name'])
            ->latest()
            ->limit(4)
            ->get();
    }

    #[Computed]
    public function alerts(): array
    {
        $query = $this->visibleLeadsQuery();
        $pendingFollowUps = FollowUp::query()
            ->visibleFor(Auth::user())
            ->where('status', FollowUpStatus::Pending->value)
            ->whereHas('lead', fn (Builder $leadQuery) => $leadQuery->where('status', RecordStatus::Active->value));

        return [
            ['label' => 'Leads sin asignar', 'description' => 'Requieren un asesor responsable', 'value' => (clone $query)->whereNull('assigned_user_id')->count(), 'icon' => 'bi-people', 'tone' => 'danger'],
            ['label' => 'Sin contacto reciente', 'description' => 'Más de 24 horas sin actividad', 'value' => (clone $query)->where(function (Builder $leadQuery): void {
                $leadQuery->whereNull('last_contact_at')->orWhere('last_contact_at', '<', now()->subDay());
            })->count(), 'icon' => 'bi-telephone-forward', 'tone' => 'green'],
            ['label' => 'Seguimientos vencidos', 'description' => 'Requieren atención inmediata', 'value' => (clone $pendingFollowUps)->where('scheduled_at', '<', now())->count(), 'icon' => 'bi-calendar-x', 'tone' => 'blue'],
            ['label' => 'Oportunidades activas', 'description' => 'En negociación o cita programada', 'value' => (clone $query)->whereHas('pipelineStatus', fn (Builder $statusQuery) => $statusQuery->whereIn('slug', ['appointment', 'negotiation']))->count(), 'icon' => 'bi-exclamation-triangle', 'tone' => 'amber'],
        ];
    }

    public function stageClass(?string $slug): string
    {
        return match ($slug) {
            'new' => 'is-sky', 'contacted' => 'is-green', 'follow_up' => 'is-amber', 'appointment' => 'is-purple', 'negotiation' => 'is-orange', 'closed_won' => 'is-emerald', 'lost' => 'is-red', default => 'is-neutral',
        };
    }

    public function activityIcon(?string $type): string
    {
        return match ($type) {
            'CALL' => 'bi-telephone', 'WHATSAPP' => 'bi-whatsapp', 'EMAIL' => 'bi-envelope', 'VISIT' => 'bi-calendar-check', default => 'bi-plus-lg',
        };
    }

    public function avatarTone(int $id): string
    {
        return ['blue', 'purple', 'pink', 'green', 'orange'][$id % 5];
    }

    public function lastContactLabel(?Carbon $date): string
    {
        if ($date === null) {
            return 'Sin contacto';
        }

        return $date->isToday() ? 'Hoy, '.$date->format('H:i') : $date->diffForHumans();
    }

    private function visibleLeadsQuery(): Builder
    {
        return Lead::query()->visibleFor(Auth::user())->where('status', RecordStatus::Active->value);
    }

    private function filteredLeadsQuery(): Builder
    {
        $qualifiedStatuses = ['appointment', 'negotiation', 'closed_won'];

        return $this->visibleLeadsQuery()
            ->when($this->search !== '', function (Builder $query): void {
                $search = trim($this->search);
                $query->where(function (Builder $searchQuery) use ($search): void {
                    $searchQuery->where('full_name', 'like', '%'.$search.'%')->orWhere('phone', 'like', '%'.$search.'%')->orWhere('email', 'like', '%'.$search.'%');
                });
            })
            ->when($this->source !== '', fn (Builder $query) => $query->where('source_id', (int) $this->source))
            ->when($this->stage !== '', fn (Builder $query) => $query->where('status_id', (int) $this->stage))
            ->when($this->assignedUser !== '', fn (Builder $query) => $query->where('assigned_user_id', (int) $this->assignedUser))
            ->when($this->district !== '', fn (Builder $query) => $query->where('district', 'like', '%'.trim($this->district).'%'))
            ->when($this->dateValue($this->dateFrom) !== null, fn (Builder $query) => $query->whereDate('entered_at', '>=', $this->dateValue($this->dateFrom)))
            ->when($this->dateValue($this->dateTo) !== null, fn (Builder $query) => $query->whereDate('entered_at', '<=', $this->dateValue($this->dateTo)))
            ->when($this->tab === 'assigned', fn (Builder $query) => $query->whereNotNull('assigned_user_id'))
            ->when($this->tab === 'unassigned', fn (Builder $query) => $query->whereNull('assigned_user_id'))
            ->when($this->tab === 'qualified', fn (Builder $query) => $query->whereHas('pipelineStatus', fn (Builder $statusQuery) => $statusQuery->whereIn('slug', $qualifiedStatuses)));
    }

    private function dateValue(string $value): ?string
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1 ? $value : null;
    }

    private function percentageChange(int|float $current, int|float $previous): string
    {
        if ($previous == 0) {
            return $current > 0 ? '+100%' : '+0%';
        }

        $change = (($current - $previous) / $previous) * 100;
        $prefix = $change >= 0 ? '+' : '';

        return $prefix.number_format($change, 1).'%';
    }
};
