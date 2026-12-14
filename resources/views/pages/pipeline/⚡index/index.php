<?php

use App\Actions\Leads\UpdateLeadStageAction;
use App\Enums\FollowUpStatus;
use App\Enums\FollowUpType;
use App\Enums\RecordStatus;
use App\Enums\ReportType;
use App\Enums\ReservationStatus;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\LeadSource;
use App\Models\LeadStatus;
use App\Models\Reservation;
use App\Models\User;
use App\Support\Reports\ExportsModuleReports;
use Flux\Flux;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

new #[Title('Pipeline')] class extends Component
{
    use ExportsModuleReports;

    #[Url]
    public string $search = '';

    #[Url]
    public string $assignedUser = '';

    #[Url]
    public string $source = '';

    #[Url]
    public string $dateFrom = '';

    #[Url]
    public string $dateTo = '';

    public function mount(): void
    {
        Gate::authorize('pipeline.view');
        Auth::user()->loadMissing('role');
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'assignedUser', 'source', 'dateFrom', 'dateTo'], true)) {
            $this->resetComputedState();
        }
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->assignedUser = '';
        $this->source = '';
        $this->dateFrom = '';
        $this->dateTo = '';
    }

    public function moveLead(int $leadId, int $statusId, UpdateLeadStageAction $updateLeadStage): void
    {
        $lead = Lead::query()->findOrFail($leadId);
        LeadStatus::query()->where('status', RecordStatus::Active->value)->findOrFail($statusId);
        Gate::authorize('update', $lead);
        Gate::authorize('pipeline.edit');

        $updateLeadStage->handle($lead, $statusId, Auth::user());
        Flux::toast(variant: 'success', text: 'Etapa actualizada.');
    }

    public function exportPipeline(string $format = 'csv'): StreamedResponse
    {
        Gate::authorize('pipeline.view');

        $leads = $this->filteredLeadsQuery()
            ->with(['pipelineStatus', 'assignedUser', 'source'])
            ->latest('entered_at')
            ->limit(5000)
            ->get();

        $rows = $leads->map(fn (Lead $lead): array => [
            $lead->full_name,
            $lead->pipelineStatus?->name,
            $lead->source?->name,
            $lead->district,
            $lead->budgetDisplay(),
            $lead->assignedUser?->name ?? 'Sin asesor',
            $lead->next_follow_up_at?->format('d/m/Y H:i'),
            $lead->entered_at?->format('d/m/Y H:i'),
        ])->all();

        return $this->downloadModuleReport(
            ReportType::Pipeline,
            'Pipeline',
            ['Lead', 'Etapa', 'Origen', 'Distrito', 'Presupuesto', 'Asesor', 'Próximo seguimiento', 'Ingreso'],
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
    public function statuses(): Collection
    {
        return LeadStatus::query()
            ->where('status', RecordStatus::Active->value)
            ->orderBy('sort_order')
            ->get();
    }

    /**
     * @return array<int, array{key: string, label: string, icon: string, tone: string, count: int}>
     */
    #[Computed]
    public function funnelStages(): array
    {
        $leadQuery = $this->filteredLeadsQuery();
        $stages = [
            ['key' => 'new', 'label' => 'Prospectos nuevos', 'slugs' => ['new'], 'icon' => 'bi-person-plus-fill', 'tone' => 'blue'],
            ['key' => 'contacted', 'label' => 'Clientes contactados', 'slugs' => ['contacted'], 'icon' => 'bi-telephone-fill', 'tone' => 'cyan'],
            ['key' => 'qualified', 'label' => 'Cliente cualificado', 'slugs' => ['follow_up', 'qualified'], 'icon' => 'bi-patch-check-fill', 'tone' => 'teal'],
            ['key' => 'appointment', 'label' => 'Reunión agendada', 'slugs' => ['appointment'], 'icon' => 'bi-calendar-event-fill', 'tone' => 'violet'],
            ['key' => 'meeting_completed', 'label' => 'Reunión concretada', 'slugs' => ['meeting_completed'], 'icon' => 'bi-camera-video-fill', 'tone' => 'purple'],
            ['key' => 'separation_paid', 'label' => 'Separación pagada', 'slugs' => ['separation_paid'], 'icon' => 'bi-cash-coin', 'tone' => 'amber'],
            ['key' => 'negotiation', 'label' => 'Negociaciones activas', 'slugs' => ['negotiation'], 'icon' => 'bi-chat-left-dots-fill', 'tone' => 'orange'],
            ['key' => 'closed_won', 'label' => 'Ventas cerradas', 'slugs' => ['closed_won'], 'icon' => 'bi-trophy-fill', 'tone' => 'green'],
            ['key' => 'lost', 'label' => 'Venta perdida', 'slugs' => ['lost'], 'icon' => 'bi-x-circle-fill', 'tone' => 'red'],
        ];

        return collect($stages)
            ->map(function (array $stage) use ($leadQuery): array {
                $slugs = $stage['slugs'];
                unset($stage['slugs']);

                $stage['count'] = (clone $leadQuery)
                    ->whereHas('pipelineStatus', fn (Builder $query) => $query->whereIn('slug', $slugs))
                    ->count();

                return $stage;
            })
            ->all();
    }

    #[Computed]
    public function sources(): Collection
    {
        return LeadSource::query()
            ->where('status', RecordStatus::Active->value)
            ->orderBy('name')
            ->get();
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
        return $this->filteredLeadsQuery()
            ->with(['pipelineStatus', 'assignedUser', 'source'])
            ->latest('entered_at')
            ->limit(300)
            ->get()
            ->groupBy('status_id');
    }

    #[Computed]
    public function pipelineStats(): array
    {
        $user = Auth::user();
        $leadQuery = $this->visibleLeadsQuery();
        $currentStart = now()->startOfMonth();
        $currentEnd = now()->endOfMonth();
        $previousStart = now()->subMonthNoOverflow()->startOfMonth();
        $previousEnd = now()->subMonthNoOverflow()->endOfMonth();

        $currentLeads = fn (): int => (clone $leadQuery)->whereBetween('entered_at', [$currentStart, $currentEnd])->count();
        $previousLeads = fn (): int => (clone $leadQuery)->whereBetween('entered_at', [$previousStart, $previousEnd])->count();
        $currentVisits = fn (): int => FollowUp::query()->visibleFor($user)->where('status', FollowUpStatus::Pending->value)->where('type', FollowUpType::Visit->value)->whereBetween('scheduled_at', [$currentStart, $currentEnd])->count();
        $previousVisits = fn (): int => FollowUp::query()->visibleFor($user)->where('status', FollowUpStatus::Pending->value)->where('type', FollowUpType::Visit->value)->whereBetween('scheduled_at', [$previousStart, $previousEnd])->count();
        $currentProposals = fn (): int => (clone $leadQuery)->whereHas('pipelineStatus', fn (Builder $query) => $query->where('slug', 'negotiation'))->whereBetween('entered_at', [$currentStart, $currentEnd])->count();
        $previousProposals = fn (): int => (clone $leadQuery)->whereHas('pipelineStatus', fn (Builder $query) => $query->where('slug', 'negotiation'))->whereBetween('entered_at', [$previousStart, $previousEnd])->count();
        $currentReservations = fn (): int => Reservation::query()->visibleFor($user)->whereIn('status', [ReservationStatus::Active->value, ReservationStatus::Completed->value])->whereBetween('reserved_at', [$currentStart, $currentEnd])->count();
        $previousReservations = fn (): int => Reservation::query()->visibleFor($user)->whereIn('status', [ReservationStatus::Active->value, ReservationStatus::Completed->value])->whereBetween('reserved_at', [$previousStart, $previousEnd])->count();

        $total = (clone $leadQuery)->count();
        $won = (clone $leadQuery)->whereHas('pipelineStatus', fn (Builder $query) => $query->where('slug', 'closed_won'))->count();

        return [
            ['key' => 'leads', 'label' => 'Leads activos', 'value' => number_format($total), 'change' => $this->percentageChange($currentLeads(), $previousLeads()), 'icon' => 'bi-people', 'tone' => 'blue'],
            ['key' => 'visits', 'label' => 'Visitas agendadas', 'value' => number_format(FollowUp::query()->visibleFor($user)->where('status', FollowUpStatus::Pending->value)->where('type', FollowUpType::Visit->value)->where('scheduled_at', '>=', now())->count()), 'change' => $this->percentageChange($currentVisits(), $previousVisits()), 'icon' => 'bi-calendar-check', 'tone' => 'cyan'],
            ['key' => 'proposals', 'label' => 'Propuestas', 'value' => number_format((clone $leadQuery)->whereHas('pipelineStatus', fn (Builder $query) => $query->where('slug', 'negotiation'))->count()), 'change' => $this->percentageChange($currentProposals(), $previousProposals()), 'icon' => 'bi-file-earmark-text', 'tone' => 'amber'],
            ['key' => 'reservations', 'label' => 'Reservas', 'value' => number_format(Reservation::query()->visibleFor($user)->where('status', ReservationStatus::Active->value)->count()), 'change' => $this->percentageChange($currentReservations(), $previousReservations()), 'icon' => 'bi-handshake', 'tone' => 'purple'],
            ['key' => 'conversion', 'label' => 'Conversión', 'value' => $total > 0 ? number_format(($won / $total) * 100, 1).'%' : '0.0%', 'change' => $this->percentageChange($won, $total), 'icon' => 'bi-bar-chart', 'tone' => 'indigo'],
        ];
    }

    #[Computed]
    public function recentActivities(): Collection
    {
        return LeadActivity::query()
            ->whereHas('lead', fn (Builder $query) => $query->visibleFor(Auth::user()))
            ->with(['lead:id,full_name', 'user:id,name'])
            ->latest()
            ->limit(5)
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
            ['label' => 'Leads con seguimiento vencido', 'description' => 'Sin seguimiento en los últimos 3 días', 'value' => (clone $pendingFollowUps)->where('scheduled_at', '<', now())->count(), 'icon' => 'bi-stopwatch', 'tone' => 'danger'],
            ['label' => 'Visitas próximas', 'description' => 'Visitas agendadas para hoy o mañana', 'value' => (clone $pendingFollowUps)->where('type', FollowUpType::Visit->value)->whereBetween('scheduled_at', [now()->startOfDay(), now()->addDay()->endOfDay()])->count(), 'icon' => 'bi-calendar-event', 'tone' => 'amber'],
            ['label' => 'Leads estancados', 'description' => 'Sin contacto por más de 7 días', 'value' => (clone $query)->where(function (Builder $leadQuery): void {
                $leadQuery->whereNull('last_contact_at')->orWhere('last_contact_at', '<', now()->subDays(7));
            })->count(), 'icon' => 'bi-exclamation-triangle', 'tone' => 'danger'],
            ['label' => 'Leads sin asesor asignado', 'description' => 'Disponibles para asignación', 'value' => (clone $query)->whereNull('assigned_user_id')->count(), 'icon' => 'bi-people', 'tone' => 'blue'],
        ];
    }

    public function stageLeads(int $statusId): Collection
    {
        return $this->leads->get($statusId, collect());
    }

    public function stageTotal(int $statusId): string
    {
        $amount = $this->stageLeads($statusId)->sum(fn (Lead $lead): float => (float) ($lead->budget_max ?? $lead->budget_min ?? 0));

        return 'S/ '.number_format($amount, 0);
    }

    /** @return array{label: string, class: string} */
    public function priorityFor(Lead $lead): array
    {
        if ($lead->next_follow_up_at?->isPast()) {
            return ['label' => 'Alta', 'class' => 'is-high'];
        }

        if ($lead->next_follow_up_at !== null && $lead->next_follow_up_at->diffInDays(now()) <= 2) {
            return ['label' => 'Media', 'class' => 'is-medium'];
        }

        return ['label' => 'Baja', 'class' => 'is-low'];
    }

    public function followUpLabel(?Carbon $date): string
    {
        if ($date === null) {
            return 'Sin seguimiento';
        }

        if ($date->isToday()) {
            return 'Hoy '.$date->format('H:i');
        }

        if ($date->isTomorrow()) {
            return 'Mañana '.$date->format('H:i');
        }

        return $date->format('d M H:i');
    }

    public function avatarTone(int $id): string
    {
        return ['blue', 'purple', 'pink', 'green', 'orange'][$id % 5];
    }

    public function activityIcon(?string $type): string
    {
        return match ($type) {
            'CALL' => 'bi-telephone', 'WHATSAPP' => 'bi-whatsapp', 'EMAIL' => 'bi-envelope', 'VISIT' => 'bi-calendar-check', default => 'bi-plus-lg',
        };
    }

    private function visibleLeadsQuery(): Builder
    {
        return Lead::query()->visibleFor(Auth::user())->where('status', RecordStatus::Active->value);
    }

    private function filteredLeadsQuery(): Builder
    {
        return $this->visibleLeadsQuery()
            ->when($this->search !== '', function (Builder $query): void {
                $search = trim($this->search);
                $query->where(function (Builder $searchQuery) use ($search): void {
                    $searchQuery->where('full_name', 'like', '%'.$search.'%')->orWhere('phone', 'like', '%'.$search.'%')->orWhere('email', 'like', '%'.$search.'%')->orWhere('district', 'like', '%'.$search.'%');
                });
            })
            ->when($this->assignedUser !== '', fn (Builder $query) => $query->where('assigned_user_id', (int) $this->assignedUser))
            ->when($this->source !== '', fn (Builder $query) => $query->where('source_id', (int) $this->source))
            ->when($this->dateValue($this->dateFrom) !== null, fn (Builder $query) => $query->whereDate('entered_at', '>=', $this->dateValue($this->dateFrom)))
            ->when($this->dateValue($this->dateTo) !== null, fn (Builder $query) => $query->whereDate('entered_at', '<=', $this->dateValue($this->dateTo)));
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

    private function resetComputedState(): void
    {
        unset($this->leads, $this->funnelStages, $this->pipelineStats, $this->recentActivities, $this->alerts);
    }
};
