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
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

new #[Title('Calendario')] class extends Component
{
    use ExportsModuleReports;

    private const START_HOUR = 8;

    private const END_HOUR = 19;

    #[Url]
    public string $viewMode = 'week';

    #[Url]
    public string $cursorDate = '';

    #[Url]
    public string $dateFrom = '';

    #[Url]
    public string $dateTo = '';

    #[Url]
    public string $status = '';

    #[Url]
    public string $assignedUser = '';

    #[Url]
    public string $type = '';

    #[Url]
    public string $search = '';

    public bool $showForm = false;

    public ?int $editingId = null;

    public array $form = [];

    public function mount(): void
    {
        Gate::authorize('appointments.view');
        Auth::user()->loadMissing('role');

        $this->cursorDate = $this->validDate($this->cursorDate) ?? now()->toDateString();
        $this->syncDateRange();
        $this->resetForm();
    }

    public function setViewMode(string $mode): void
    {
        if (! in_array($mode, ['day', 'week', 'month'], true)) {
            return;
        }

        $this->viewMode = $mode;
        $this->syncDateRange();
    }

    public function today(): void
    {
        $this->cursorDate = now()->toDateString();
        $this->syncDateRange();
    }

    public function previousPeriod(): void
    {
        $date = $this->cursorCarbon();
        $this->cursorDate = match ($this->viewMode) {
            'day' => $date->subDay()->toDateString(),
            'month' => $date->subMonthNoOverflow()->toDateString(),
            default => $date->subWeek()->toDateString(),
        };
        $this->syncDateRange();
    }

    public function nextPeriod(): void
    {
        $date = $this->cursorCarbon();
        $this->cursorDate = match ($this->viewMode) {
            'day' => $date->addDay()->toDateString(),
            'month' => $date->addMonthNoOverflow()->toDateString(),
            default => $date->addWeek()->toDateString(),
        };
        $this->syncDateRange();
    }

    public function previousMonth(): void
    {
        $this->cursorDate = $this->cursorCarbon()->subMonthNoOverflow()->toDateString();
        $this->syncDateRange();
    }

    public function nextMonth(): void
    {
        $this->cursorDate = $this->cursorCarbon()->addMonthNoOverflow()->toDateString();
        $this->syncDateRange();
    }

    public function chooseDate(string $date): void
    {
        $validDate = $this->validDate($date);

        if ($validDate === null) {
            return;
        }

        $this->cursorDate = $validDate;
        $this->syncDateRange();
    }

    public function resetFilters(): void
    {
        $this->status = '';
        $this->assignedUser = '';
        $this->type = '';
        $this->search = '';
        $this->today();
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

    public function closeForm(): void
    {
        $this->showForm = false;
        $this->resetForm();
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
            Flux::toast(variant: 'success', text: 'Evento actualizado.');
        } else {
            FollowUp::query()->create($data);
            Flux::toast(variant: 'success', text: 'Evento creado en el calendario.');
        }

        $lead->update(['next_follow_up_at' => $validated['scheduled_at']]);
        $this->closeForm();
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
        Flux::toast(variant: 'success', text: 'Actividad completada.');
    }

    public function cancel(int $followUpId): void
    {
        $followUp = FollowUp::query()->findOrFail($followUpId);
        Gate::authorize('update', $followUp);
        $followUp->update(['status' => FollowUpStatus::Cancelled->value]);
        Flux::toast(variant: 'success', text: 'Actividad cancelada.');
    }

    public function exportCalendar(string $format = 'csv'): StreamedResponse
    {
        Gate::authorize('appointments.view');

        $events = $this->filteredEventsQuery()
            ->with(['lead', 'assignedUser'])
            ->orderBy('scheduled_at')
            ->limit(5000)
            ->get();

        $rows = $events->map(fn(FollowUp $event): array => [
            $event->scheduled_at?->format('d/m/Y'),
            $event->scheduled_at?->format('H:i'),
            $event->typeLabel(),
            $event->lead?->full_name,
            $event->lead?->phone,
            $event->assignedUser?->name ?? 'Sin asesor',
            $this->displayStatus($event),
            $event->priorityLabel(),
            $event->note,
        ])->all();

        return $this->downloadModuleReport(ReportType::FollowUps, 'Calendario', ['Fecha', 'Hora', 'Tipo', 'Lead', 'Teléfono', 'Asesor', 'Estado', 'Prioridad', 'Nota'], $rows, $format, $this->dateFrom ?: null, $this->dateTo ?: null);
    }

    #[Computed]
    public function currentRoleLabel(): string
    {
        return Auth::user()->role?->name ?? 'Asesor';
    }

    #[Computed]
    public function rangeLabel(): string
    {
        $from = $this->rangeStart();
        $to = $this->rangeEnd();

        return match ($this->viewMode) {
            'day' => $from->locale('es')->translatedFormat('l, d \d\e F \d\e Y'),
            'month' => $from->locale('es')->translatedFormat('F \d\e Y'),
            default => $from->format('d') . ' - ' . $to->format('d') . ' ' . $to->locale('es')->translatedFormat('F \d\e Y'),
        };
    }

    #[Computed]
    public function metrics(): array
    {
        $query = $this->baseFollowUpsQuery();
        $today = now();
        $periodStart = $this->rangeStart()->startOfDay();
        $periodEnd = $this->rangeEnd()->endOfDay();
        $periodQuery = (clone $query)->whereBetween('scheduled_at', [$periodStart, $periodEnd]);
        $closed = (clone $periodQuery)->where('status', FollowUpStatus::Completed->value)->count();
        $pending = (clone $periodQuery)->where('status', FollowUpStatus::Pending->value)->count();

        return [
            ['label' => 'Actividades hoy', 'value' => (clone $query)->whereDate('scheduled_at', $today)->count(), 'detail' => 'vs. ayer', 'icon' => 'bi-calendar-check', 'tone' => 'blue'],
            ['label' => 'Visitas programadas', 'value' => (clone $query)->where('type', FollowUpType::Visit->value)->where('status', FollowUpStatus::Pending->value)->where('scheduled_at', '>=', $today)->count(), 'detail' => 'próximas', 'icon' => 'bi-house-check', 'tone' => 'cyan'],
            ['label' => 'Seguimientos pendientes', 'value' => $pending, 'detail' => 'requieren atención', 'icon' => 'bi-clipboard-check', 'tone' => 'red'],
            ['label' => 'Reuniones', 'value' => (clone $periodQuery)->where('type', FollowUpType::Meeting->value)->count(), 'detail' => 'en el periodo', 'icon' => 'bi-people', 'tone' => 'violet'],
            ['label' => 'Cumplimiento', 'value' => ($closed + $pending) > 0 ? (int) round(($closed / ($closed + $pending)) * 100) . '%' : '0%', 'detail' => 'eventos cerrados', 'icon' => 'bi-graph-up-arrow', 'tone' => 'green'],
        ];
    }

    #[Computed]
    public function weekDays(): Collection
    {
        $start = $this->cursorCarbon()->startOfWeek();

        return collect(range(0, 6))->map(function (int $offset) use ($start): array {
            $date = $start->copy()->addDays($offset);

            return [
                'date' => $date->toDateString(),
                'short' => ucfirst($date->locale('es')->isoFormat('ddd')),
                'day' => $date->format('d'),
                'month' => $date->locale('es')->isoFormat('MMM'),
                'isToday' => $date->isToday(),
            ];
        });
    }

    #[Computed]
    public function hours(): array
    {
        return range(self::START_HOUR, self::END_HOUR);
    }

    #[Computed]
    public function calendarEvents(): Collection
    {
        return $this->filteredEventsQuery()
            ->with(['lead:id,full_name,phone', 'assignedUser:id,name'])
            ->orderBy('scheduled_at')
            ->get();
    }

    #[Computed]
    public function eventsByDay(): array
    {
        return $this->calendarEvents->groupBy(fn(FollowUp $event): string => $event->scheduled_at->toDateString())->all();
    }

    #[Computed]
    public function monthDays(): Collection
    {
        $cursor = $this->cursorCarbon();
        $start = $cursor->copy()->startOfMonth()->startOfWeek();
        $end = $cursor->copy()->endOfMonth()->endOfWeek();
        $days = [];

        for ($date = $start->copy(); $date->lte($end); $date->addDay()) {
            $days[] = [
                'date' => $date->toDateString(),
                'day' => $date->format('j'),
                'isCurrentMonth' => $date->month === $cursor->month,
                'isToday' => $date->isToday(),
            ];
        }

        return collect($days);
    }

    #[Computed]
    public function agendaForSelectedDay(): Collection
    {
        return $this->baseFollowUpsQuery()
            ->whereDate('scheduled_at', $this->cursorCarbon())
            ->with(['lead:id,full_name,phone', 'assignedUser:id,name'])
            ->orderBy('scheduled_at')
            ->limit(8)
            ->get();
    }

    #[Computed]
    public function upcomingEvents(): Collection
    {
        return $this->baseFollowUpsQuery()
            ->where('status', FollowUpStatus::Pending->value)
            ->where('scheduled_at', '>=', now())
            ->with(['lead:id,full_name', 'assignedUser:id,name'])
            ->orderBy('scheduled_at')
            ->limit(5)
            ->get();
    }

    #[Computed]
    public function recentEvents(): Collection
    {
        return $this->baseFollowUpsQuery()
            ->with(['lead:id,full_name', 'assignedUser:id,name'])
            ->latest('updated_at')
            ->limit(6)
            ->get();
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
            ->when($user->isSupervisor(), fn(Builder $query) => $query->where(function (Builder $teamQuery) use ($user): void {
                $teamQuery->whereKey($user->id)->orWhere('supervisor_user_id', $user->id);
            }))
            ->when($user->isAsesor(), fn(Builder $query) => $query->whereKey($user->id))
            ->orderBy('name')
            ->get(['id', 'name']);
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

    public function displayStatus(FollowUp $event): string
    {
        if ($event->status === FollowUpStatus::Pending->value && $event->scheduled_at?->isPast()) {
            return 'Vencido';
        }

        return $event->statusLabel();
    }

    public function statusClass(FollowUp $event): string
    {
        if ($event->status === FollowUpStatus::Pending->value && $event->scheduled_at?->isPast()) {
            return 'is-overdue';
        }

        return match ($event->status) {
            FollowUpStatus::Completed->value => 'is-completed',
            FollowUpStatus::Cancelled->value => 'is-cancelled',
            default => 'is-pending',
        };
    }

    public function eventTop(FollowUp $event): int
    {
        $minutes = (($event->scheduled_at?->hour ?? self::START_HOUR) - self::START_HOUR) * 60 + ($event->scheduled_at?->minute ?? 0);

        return max(4, min((int) ($minutes * 76 / 60) + 4, (self::END_HOUR - self::START_HOUR + 1) * 76 - 76));
    }

    public function eventHeight(FollowUp $event): int
    {
        return $event->type === FollowUpType::Meeting->value || $event->type === FollowUpType::Visit->value ? 76 : 64;
    }

    public function eventStyle(FollowUp $event): string
    {
        return 'top: ' . $this->eventTop($event) . 'px; min-height: ' . $this->eventHeight($event) . 'px;';
    }

    public function formatEventDate(?Carbon $date): string
    {
        if ($date === null) {
            return 'Sin fecha';
        }

        if ($date->isToday()) {
            return 'Hoy ' . $date->format('H:i');
        }

        if ($date->isTomorrow()) {
            return 'Mañana ' . $date->format('H:i');
        }

        return $date->format('d/m H:i');
    }

    private function baseFollowUpsQuery(): Builder
    {
        return FollowUp::query()
            ->visibleFor(Auth::user())
            ->whereHas('lead', fn(Builder $query) => $query->visibleFor(Auth::user())->where('status', RecordStatus::Active->value));
    }

    private function filteredEventsQuery(): Builder
    {
        return $this->baseFollowUpsQuery()
            ->whereBetween('scheduled_at', [$this->filterRangeStart(), $this->filterRangeEnd()])
            ->when($this->status !== '', fn(Builder $query) => $query->where('status', $this->status))
            ->when($this->assignedUser !== '', fn(Builder $query) => $query->where('assigned_user_id', (int) $this->assignedUser))
            ->when($this->type !== '', fn(Builder $query) => $query->where('type', $this->type))
            ->when(trim($this->search) !== '', function (Builder $query): void {
                $search = trim($this->search);
                $query->whereHas('lead', function (Builder $leadQuery) use ($search): void {
                    $leadQuery->where('full_name', 'like', '%' . $search . '%')
                        ->orWhere('phone', 'like', '%' . $search . '%')
                        ->orWhere('email', 'like', '%' . $search . '%');
                });
            });
    }

    private function syncDateRange(): void
    {
        $this->dateFrom = $this->rangeStart()->toDateString();
        $this->dateTo = $this->rangeEnd()->toDateString();
    }

    private function rangeStart(): Carbon
    {
        $date = $this->cursorCarbon();

        return match ($this->viewMode) {
            'day' => $date->startOfDay(),
            'month' => $date->startOfMonth(),
            default => $date->startOfWeek(),
        };
    }

    private function rangeEnd(): Carbon
    {
        $date = $this->cursorCarbon();

        return match ($this->viewMode) {
            'day' => $date->endOfDay(),
            'month' => $date->endOfMonth(),
            default => $date->endOfWeek(),
        };
    }

    public function cursorCarbon(): Carbon
    {
        return Carbon::parse($this->validDate($this->cursorDate) ?? now()->toDateString());
    }

    private function filterRangeStart(): Carbon
    {
        return Carbon::parse($this->validDate($this->dateFrom) ?? $this->rangeStart()->toDateString())->startOfDay();
    }

    private function filterRangeEnd(): Carbon
    {
        return Carbon::parse($this->validDate($this->dateTo) ?? $this->rangeEnd()->toDateString())->endOfDay();
    }

    private function validDate(string $value): ?string
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1 ? $value : null;
    }
};
