<?php

use App\Enums\FollowUpPriority;
use App\Enums\FollowUpStatus;
use App\Enums\FollowUpType;
use App\Enums\RecordStatus;
use App\Enums\ReportType;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\User;
use App\Support\Reports\ExportsModuleReports;
use Flux\Flux;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

new #[Title('Seguimientos')] class extends Component
{
    use ExportsModuleReports;

    private const PAGE_SIZE = 10;

    #[Url]
    public string $search = '';

    #[Url]
    public string $status = '';

    #[Url]
    public string $priority = '';

    #[Url]
    public string $assignedUser = '';

    #[Url]
    public string $type = '';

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

    public function mount(): void
    {
        Gate::authorize('viewAny', FollowUp::class);
        Auth::user()->loadMissing('role');

        if ($this->showForm) {
            Gate::authorize('create', FollowUp::class);
        }

        $this->resetForm();
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'status', 'priority', 'assignedUser', 'type', 'dateFrom', 'dateTo'], true)) {
            $this->page = 1;
        }
    }

    public function setTab(string $tab): void
    {
        if (! array_key_exists($tab, $this->followUpTabs)) {
            return;
        }

        $this->tab = $tab;
        $this->page = 1;
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->status = '';
        $this->priority = '';
        $this->assignedUser = '';
        $this->type = '';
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
            'lead_id' => null,
            'assigned_user_id' => Auth::id(),
            'type' => FollowUpType::Call->value,
            'scheduled_at' => now()->addDay()->format('Y-m-d\TH:i'),
            'priority' => FollowUpPriority::Normal->value,
            'note' => '',
        ];
    }

    public function create(): void
    {
        Gate::authorize('create', FollowUp::class);
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $followUpId): void
    {
        $followUp = FollowUp::query()->findOrFail($followUpId);
        Gate::authorize('update', $followUp);

        $this->editingId = $followUp->id;
        $this->form = [
            'lead_id' => $followUp->lead_id,
            'assigned_user_id' => $followUp->assigned_user_id,
            'type' => $followUp->type,
            'scheduled_at' => $followUp->scheduled_at?->format('Y-m-d\TH:i'),
            'priority' => $followUp->priority,
            'note' => $followUp->note,
        ];
        $this->showForm = true;
    }

    public function save(): void
    {
        $followUp = $this->editingId ? FollowUp::query()->findOrFail($this->editingId) : null;
        $followUp ? Gate::authorize('update', $followUp) : Gate::authorize('create', FollowUp::class);

        $validated = $this->validate([
            'form.lead_id' => ['required', 'integer', 'exists:leads,id'],
            'form.assigned_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'form.type' => ['required', Rule::in(array_column(FollowUpType::cases(), 'value'))],
            'form.scheduled_at' => ['required', 'date'],
            'form.priority' => ['required', Rule::in(array_column(FollowUpPriority::cases(), 'value'))],
            'form.note' => ['nullable', 'string', 'max:1000'],
        ])['form'];

        $lead = Lead::query()->findOrFail((int) $validated['lead_id']);
        Gate::authorize('view', $lead);

        $assignedUserId = $validated['assigned_user_id'] !== null
            ? (int) $validated['assigned_user_id']
            : (int) ($lead->assigned_user_id ?: Auth::id());

        abort_unless(Auth::user()->canAssignTo($assignedUserId), 403);

        $data = [
            'lead_id' => $lead->id,
            'assigned_user_id' => $assignedUserId,
            'type' => $validated['type'],
            'scheduled_at' => $validated['scheduled_at'],
            'priority' => $validated['priority'],
            'note' => $validated['note'] ?: null,
        ];

        if ($followUp instanceof FollowUp) {
            $followUp->update($data);
            Flux::toast(variant: 'success', text: 'Seguimiento actualizado.');
        } else {
            FollowUp::query()->create($data);
            Flux::toast(variant: 'success', text: 'Seguimiento programado.');
        }

        $lead->update(['next_follow_up_at' => $validated['scheduled_at']]);
        $this->showForm = false;
        $this->resetForm();
    }

    public function complete(int $followUpId): void
    {
        $followUp = FollowUp::query()->findOrFail($followUpId);
        Gate::authorize('update', $followUp);

        $followUp->update([
            'status' => FollowUpStatus::Completed->value,
            'completed_at' => now(),
            'completed_by_user_id' => Auth::id(),
        ]);

        $followUp->lead()->update(['last_contact_at' => now()]);
        Flux::toast(variant: 'success', text: 'Seguimiento completado.');
    }

    public function cancel(int $followUpId): void
    {
        $followUp = FollowUp::query()->findOrFail($followUpId);
        Gate::authorize('update', $followUp);
        $followUp->update(['status' => FollowUpStatus::Cancelled->value]);
        Flux::toast(variant: 'success', text: 'Seguimiento cancelado.');
    }

    public function exportFollowUps(string $format = 'csv'): StreamedResponse
    {
        Gate::authorize('viewAny', FollowUp::class);

        $followUps = $this->filteredFollowUpsQuery()
            ->with(['lead', 'assignedUser'])
            ->orderBy('scheduled_at')
            ->limit(5000)
            ->get();

        $rows = $followUps->map(fn (FollowUp $followUp): array => [
            $followUp->scheduled_at?->format('d/m/Y H:i'),
            $followUp->lead?->full_name,
            $followUp->lead?->phone,
            $followUp->typeLabel(),
            $followUp->priorityLabel(),
            $followUp->assignedUser?->name ?? 'Sin asesor',
            $this->displayStatus($followUp),
            $followUp->note,
        ])->all();

        return $this->downloadModuleReport(ReportType::FollowUps, 'Seguimientos', ['Fecha', 'Lead', 'Teléfono', 'Tipo', 'Prioridad', 'Asesor', 'Estado', 'Nota'], $rows, $format, $this->dateFrom ?: null, $this->dateTo ?: null);
    }

    #[Computed]
    public function currentRoleLabel(): string
    {
        return Auth::user()->role?->name ?? 'Asesor';
    }

    #[Computed]
    public function followUps(): Collection
    {
        return $this->filteredFollowUpsQuery()
            ->with(['lead.pipelineStatus', 'assignedUser'])
            ->orderBy('scheduled_at')
            ->forPage($this->page, self::PAGE_SIZE)
            ->get();
    }

    #[Computed]
    public function followUpCount(): int
    {
        return $this->filteredFollowUpsQuery()->count();
    }

    #[Computed]
    public function totalPages(): int
    {
        return max(1, (int) ceil($this->followUpCount / self::PAGE_SIZE));
    }

    #[Computed]
    public function pageLinks(): array
    {
        $lastPage = $this->totalPages;
        $start = max(1, min($this->page - 2, $lastPage - 4));

        return range($start, min($lastPage, $start + 4));
    }

    #[Computed]
    public function followUpTabs(): array
    {
        $query = $this->baseFollowUpsQuery();
        $today = now();

        return [
            'all' => ['label' => 'Todos', 'count' => (clone $query)->count(), 'icon' => 'bi-list-check'],
            'today' => ['label' => 'Hoy', 'count' => (clone $query)->whereDate('scheduled_at', $today)->count(), 'icon' => 'bi-calendar-check'],
            'pending' => ['label' => 'Pendientes', 'count' => (clone $query)->where('status', FollowUpStatus::Pending->value)->count(), 'icon' => 'bi-clock'],
            'overdue' => ['label' => 'Vencidos', 'count' => (clone $query)->where('status', FollowUpStatus::Pending->value)->where('scheduled_at', '<', now())->count(), 'icon' => 'bi-exclamation-circle'],
            'completed' => ['label' => 'Completados', 'count' => (clone $query)->where('status', FollowUpStatus::Completed->value)->count(), 'icon' => 'bi-check-circle'],
        ];
    }

    #[Computed]
    public function metrics(): array
    {
        $query = $this->baseFollowUpsQuery();
        $today = now();
        $yesterday = $today->copy()->subDay();

        $todayCount = (clone $query)->whereDate('scheduled_at', $today)->count();
        $yesterdayCount = (clone $query)->whereDate('scheduled_at', $yesterday)->count();
        $pending = (clone $query)->where('status', FollowUpStatus::Pending->value)->count();
        $pendingYesterday = (clone $query)->where('status', FollowUpStatus::Pending->value)->whereDate('scheduled_at', $yesterday)->count();
        $overdue = (clone $query)->where('status', FollowUpStatus::Pending->value)->where('scheduled_at', '<', $today)->count();
        $completed = (clone $query)->where('status', FollowUpStatus::Completed->value)->count();
        $completedYesterday = (clone $query)->where('status', FollowUpStatus::Completed->value)->whereDate('completed_at', $yesterday)->count();
        $totalClosed = $completed + $pending;
        $compliance = $totalClosed > 0 ? (int) round(($completed / $totalClosed) * 100) : 0;

        return [
            ['key' => 'today', 'label' => 'Seguimientos de hoy', 'value' => number_format($todayCount), 'change' => $this->percentageChange($todayCount, $yesterdayCount), 'comparison' => 'vs. ayer', 'icon' => 'bi-calendar-check', 'tone' => 'blue'],
            ['key' => 'pending', 'label' => 'Pendientes', 'value' => number_format($pending), 'change' => $this->percentageChange($pending, $pendingYesterday), 'comparison' => 'vs. ayer', 'icon' => 'bi-clock', 'tone' => 'amber'],
            ['key' => 'overdue', 'label' => 'Vencidos', 'value' => number_format($overdue), 'change' => $this->percentageChange($overdue, $pendingYesterday), 'comparison' => 'vs. ayer', 'icon' => 'bi-exclamation-triangle', 'tone' => 'red'],
            ['key' => 'completed', 'label' => 'Completados', 'value' => number_format($completed), 'change' => $this->percentageChange($completed, $completedYesterday), 'comparison' => 'vs. ayer', 'icon' => 'bi-check-circle', 'tone' => 'green'],
            ['key' => 'compliance', 'label' => 'Cumplimiento', 'value' => $compliance.'%', 'change' => $this->percentageChange($compliance, 100), 'comparison' => 'del periodo', 'icon' => 'bi-bar-chart', 'tone' => 'cyan'],
        ];
    }

    #[Computed]
    public function leads(): Collection
    {
        return Lead::query()
            ->visibleFor(Auth::user())
            ->where('status', RecordStatus::Active->value)
            ->orderBy('full_name')
            ->limit(150)
            ->get(['id', 'full_name', 'phone', 'assigned_user_id']);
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
    public function recentFollowUps(): Collection
    {
        return $this->baseFollowUpsQuery()
            ->with(['lead:id,full_name,phone', 'assignedUser:id,name'])
            ->latest('updated_at')
            ->limit(5)
            ->get();
    }

    #[Computed]
    public function agendaToday(): Collection
    {
        return $this->baseFollowUpsQuery()
            ->where('status', FollowUpStatus::Pending->value)
            ->whereDate('scheduled_at', now())
            ->with(['lead:id,full_name', 'assignedUser:id,name'])
            ->orderBy('scheduled_at')
            ->limit(6)
            ->get();
    }

    #[Computed]
    public function alerts(): array
    {
        $query = $this->baseFollowUpsQuery();

        return [
            ['label' => 'Seguimientos vencidos', 'description' => 'Requieren atención inmediata', 'value' => (clone $query)->where('status', FollowUpStatus::Pending->value)->where('scheduled_at', '<', now())->count(), 'icon' => 'bi-exclamation-triangle', 'tone' => 'red'],
            ['label' => 'Llamadas por realizar', 'description' => 'Pendientes para hoy', 'value' => (clone $query)->where('status', FollowUpStatus::Pending->value)->where('type', FollowUpType::Call->value)->whereDate('scheduled_at', now())->count(), 'icon' => 'bi-telephone', 'tone' => 'amber'],
            ['label' => 'Visitas programadas hoy', 'description' => 'Confirma con los clientes', 'value' => (clone $query)->where('status', FollowUpStatus::Pending->value)->where('type', FollowUpType::Visit->value)->whereDate('scheduled_at', now())->count(), 'icon' => 'bi-house', 'tone' => 'blue'],
            ['label' => 'Pendientes de respuesta', 'description' => 'Leads que esperan tu respuesta', 'value' => (clone $query)->where('status', FollowUpStatus::Pending->value)->whereIn('type', [FollowUpType::Email->value, FollowUpType::Whatsapp->value])->count(), 'icon' => 'bi-envelope', 'tone' => 'slate'],
        ];
    }

    public function typeIcon(string $type): string
    {
        return match ($type) {
            FollowUpType::Call->value => 'bi-telephone',
            FollowUpType::Whatsapp->value => 'bi-whatsapp',
            FollowUpType::Email->value => 'bi-envelope',
            FollowUpType::Visit->value => 'bi-house',
            FollowUpType::Meeting->value => 'bi-people',
            default => 'bi-check2',
        };
    }

    public function typeClass(string $type): string
    {
        return match ($type) {
            FollowUpType::Call->value => 'is-call',
            FollowUpType::Whatsapp->value => 'is-whatsapp',
            FollowUpType::Email->value => 'is-email',
            FollowUpType::Visit->value => 'is-visit',
            default => 'is-meeting',
        };
    }

    public function statusClass(FollowUp $followUp): string
    {
        return $this->isOverdue($followUp) ? 'is-overdue' : match ($followUp->status) {
            FollowUpStatus::Completed->value => 'is-completed',
            FollowUpStatus::Cancelled->value => 'is-cancelled',
            default => 'is-pending',
        };
    }

    public function priorityClass(string $priority): string
    {
        return match ($priority) {
            FollowUpPriority::High->value, FollowUpPriority::Urgent->value => 'is-high',
            FollowUpPriority::Low->value => 'is-low',
            default => 'is-medium',
        };
    }

    public function displayStatus(FollowUp $followUp): string
    {
        if ($this->isOverdue($followUp)) {
            return 'Vencido';
        }

        return $followUp->statusLabel();
    }

    public function isOverdue(FollowUp $followUp): bool
    {
        return $followUp->status === FollowUpStatus::Pending->value && $followUp->scheduled_at?->isPast();
    }

    public function nextAction(FollowUp $followUp): string
    {
        if ($followUp->status === FollowUpStatus::Completed->value) {
            return 'Acción completada';
        }

        if ($followUp->status === FollowUpStatus::Cancelled->value) {
            return 'Reprogramar si corresponde';
        }

        return $this->followUpDateLabel($followUp->scheduled_at);
    }

    public function followUpDateLabel(?\DateTimeInterface $date): string
    {
        if ($date === null) {
            return 'Sin fecha';
        }

        if ($date->isToday()) {
            return 'Hoy '.$date->format('H:i');
        }

        if ($date->isTomorrow()) {
            return 'Mañana '.$date->format('H:i');
        }

        return $date->format('d/m/Y H:i');
    }

    public function avatarTone(int $id): string
    {
        return ['blue', 'purple', 'pink', 'green', 'orange'][$id % 5];
    }

    private function baseFollowUpsQuery(): Builder
    {
        return FollowUp::query()
            ->visibleFor(Auth::user())
            ->whereHas('lead', fn (Builder $query) => $query->visibleFor(Auth::user())->where('status', RecordStatus::Active->value));
    }

    private function filteredFollowUpsQuery(): Builder
    {
        return $this->baseFollowUpsQuery()
            ->when($this->search !== '', function (Builder $query): void {
                $search = trim($this->search);
                $query->whereHas('lead', function (Builder $leadQuery) use ($search): void {
                    $leadQuery->where('full_name', 'like', '%'.$search.'%')->orWhere('phone', 'like', '%'.$search.'%')->orWhere('email', 'like', '%'.$search.'%');
                });
            })
            ->when($this->status !== '', fn (Builder $query) => $query->where('status', $this->status))
            ->when($this->priority !== '', fn (Builder $query) => $query->where('priority', $this->priority))
            ->when($this->assignedUser !== '', fn (Builder $query) => $query->where('assigned_user_id', (int) $this->assignedUser))
            ->when($this->type !== '', fn (Builder $query) => $query->where('type', $this->type))
            ->when($this->dateValue($this->dateFrom) !== null, fn (Builder $query) => $query->whereDate('scheduled_at', '>=', $this->dateValue($this->dateFrom)))
            ->when($this->dateValue($this->dateTo) !== null, fn (Builder $query) => $query->whereDate('scheduled_at', '<=', $this->dateValue($this->dateTo)))
            ->when($this->tab === 'today', fn (Builder $query) => $query->whereDate('scheduled_at', now()))
            ->when($this->tab === 'pending', fn (Builder $query) => $query->where('status', FollowUpStatus::Pending->value))
            ->when($this->tab === 'overdue', fn (Builder $query) => $query->where('status', FollowUpStatus::Pending->value)->where('scheduled_at', '<', now()))
            ->when($this->tab === 'completed', fn (Builder $query) => $query->where('status', FollowUpStatus::Completed->value));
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

        return ($change >= 0 ? '+' : '').number_format($change, 1).'%';
    }
};
