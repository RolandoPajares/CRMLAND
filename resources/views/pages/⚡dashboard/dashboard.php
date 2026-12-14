<?php

use App\Enums\CommissionStatus;
use App\Enums\FollowUpStatus;
use App\Enums\ReservationStatus;
use App\Enums\SaleStatus;
use App\Enums\UserRole;
use App\Models\Commission;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\LeadStatus;
use App\Models\Property;
use App\Models\Reservation;
use App\Models\Role;
use App\Models\Sale;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Panel')] class extends Component
{
    public function mount(): void
    {
        $this->currentUser()->loadMissing('role.permissions');
    }

    /**
     * @return array<int, array{key: string, label: string, value: string, raw: int|float, icon: string, tone: string, trend: array{value: string, positive: bool}}>
     */
    #[Computed]
    public function dashboardStats(): array
    {
        $user = $this->currentUser();
        $period = $this->monthWindows();

        $activeLeads = Lead::query()->visibleFor($user)->where('status', 'active')->count();
        $newLeads = Lead::query()->visibleFor($user)
            ->whereBetween('entered_at', [$period['currentStart'], $period['currentEnd']])
            ->count();
        $previousNewLeads = Lead::query()->visibleFor($user)
            ->whereBetween('entered_at', [$period['previousStart'], $period['previousEnd']])
            ->count();

        $visibleProperties = Property::query()->visibleFor($user)->where('status', 'AVAILABLE')->count();
        $newProperties = Property::query()->visibleFor($user)
            ->whereBetween('created_at', [$period['currentStart'], $period['currentEnd']])
            ->count();
        $previousNewProperties = Property::query()->visibleFor($user)
            ->whereBetween('created_at', [$period['previousStart'], $period['previousEnd']])
            ->count();

        $todayFollowUps = FollowUp::query()->visibleFor($user)
            ->where('status', FollowUpStatus::Pending->value)
            ->whereDate('scheduled_at', today())
            ->count();
        $monthlyFollowUps = FollowUp::query()->visibleFor($user)
            ->where('status', FollowUpStatus::Pending->value)
            ->whereBetween('scheduled_at', [$period['currentStart'], $period['currentEnd']])
            ->count();
        $previousMonthlyFollowUps = FollowUp::query()->visibleFor($user)
            ->where('status', FollowUpStatus::Pending->value)
            ->whereBetween('scheduled_at', [$period['previousStart'], $period['previousEnd']])
            ->count();

        $activeReservations = Reservation::query()->visibleFor($user)->where('status', 'ACTIVE')->count();
        $monthlyReservations = Reservation::query()->visibleFor($user)
            ->whereBetween('reserved_at', [$period['currentStart'], $period['currentEnd']])
            ->count();
        $previousMonthlyReservations = Reservation::query()->visibleFor($user)
            ->whereBetween('reserved_at', [$period['previousStart'], $period['previousEnd']])
            ->count();

        $monthlySales = Sale::query()->visibleFor($user)
            ->whereNot('status', SaleStatus::Cancelled->value)
            ->whereBetween('sold_at', [$period['currentStart'], $period['currentEnd']])
            ->count();
        $previousMonthlySales = Sale::query()->visibleFor($user)
            ->whereNot('status', SaleStatus::Cancelled->value)
            ->whereBetween('sold_at', [$period['previousStart'], $period['previousEnd']])
            ->count();

        $pendingCommissions = Commission::query()->visibleFor($user)
            ->where('status', CommissionStatus::Pending->value)
            ->sum('amount');
        $monthlyCommissions = Commission::query()->visibleFor($user)
            ->whereNot('status', CommissionStatus::Cancelled->value)
            ->whereBetween('created_at', [$period['currentStart'], $period['currentEnd']])
            ->sum('amount');
        $previousMonthlyCommissions = Commission::query()->visibleFor($user)
            ->whereNot('status', CommissionStatus::Cancelled->value)
            ->whereBetween('created_at', [$period['previousStart'], $period['previousEnd']])
            ->sum('amount');

        return [
            [
                'key' => 'leads',
                'label' => 'Leads activos',
                'value' => number_format($activeLeads),
                'raw' => $activeLeads,
                'icon' => 'bi-people',
                'tone' => 'blue',
                'trend' => $this->trend($newLeads, $previousNewLeads),
            ],
            [
                'key' => 'properties',
                'label' => 'Propiedades visibles',
                'value' => number_format($visibleProperties),
                'raw' => $visibleProperties,
                'icon' => 'bi-house-door',
                'tone' => 'cyan',
                'trend' => $this->trend($newProperties, $previousNewProperties),
            ],
            [
                'key' => 'followups',
                'label' => 'Seguimientos hoy',
                'value' => number_format($todayFollowUps),
                'raw' => $todayFollowUps,
                'icon' => 'bi-calendar-check',
                'tone' => 'orange',
                'trend' => $this->trend($monthlyFollowUps, $previousMonthlyFollowUps),
            ],
            [
                'key' => 'reservations',
                'label' => 'Reservas activas',
                'value' => number_format($activeReservations),
                'raw' => $activeReservations,
                'icon' => 'bi-bookmark-star',
                'tone' => 'violet',
                'trend' => $this->trend($monthlyReservations, $previousMonthlyReservations),
            ],
            [
                'key' => 'sales',
                'label' => 'Ventas del mes',
                'value' => number_format($monthlySales),
                'raw' => $monthlySales,
                'icon' => 'bi-cash-stack',
                'tone' => 'green',
                'trend' => $this->trend($monthlySales, $previousMonthlySales),
            ],
            [
                'key' => 'commissions',
                'label' => 'Comisiones pendientes',
                'value' => 'S/ '.number_format((float) $pendingCommissions, 0),
                'raw' => (float) $pendingCommissions,
                'icon' => 'bi-percent',
                'tone' => 'red',
                'trend' => $this->trend((float) $monthlyCommissions, (float) $previousMonthlyCommissions),
            ],
        ];
    }

    /**
     * Preserve the original dashboard data contract for existing consumers.
     *
     * @return array{leads: int, propiedades: int, seguimientos: int, ventas: int, comisiones: float}
     */
    #[Computed]
    public function stats(): array
    {
        $cards = collect($this->dashboardStats)->keyBy('key');

        return [
            'leads' => (int) $cards->get('leads')['raw'],
            'propiedades' => (int) $cards->get('properties')['raw'],
            'seguimientos' => (int) $cards->get('followups')['raw'],
            'ventas' => (int) $cards->get('sales')['raw'],
            'comisiones' => (float) $cards->get('commissions')['raw'],
        ];
    }

    /**
     * @return array{slug: string, name: string, description: string, scope: string}
     */
    #[Computed]
    public function activeRole(): array
    {
        $user = $this->currentUser();
        $role = $user->role;

        if ($role === null) {
            return [
                'slug' => UserRole::Asesor->value,
                'name' => 'Asesor',
                'description' => 'Gestiona sus leads, clientes y oportunidades asignadas.',
                'scope' => 'Vista personal',
            ];
        }

        return [
            'slug' => $role->slug,
            'name' => $role->name,
            'description' => $role->description ?? '',
            'scope' => match ($role->slug) {
                UserRole::Administrador->value => 'Toda la operación',
                UserRole::Supervisor->value => 'Equipo asignado',
                default => 'Actividad personal',
            },
        ];
    }

    /**
     * @return Collection<int, array{label: string, leads: int, reservations: int, sales: int}>
     */
    #[Computed]
    public function commercialEvolution(): Collection
    {
        $user = $this->currentUser();
        $start = CarbonImmutable::now()->startOfMonth()->subMonths(5);
        $end = CarbonImmutable::now();

        $leadCounts = $this->monthlyCounts(Lead::query()->visibleFor($user), 'entered_at', $start, $end);
        $reservationCounts = $this->monthlyCounts(
            Reservation::query()->visibleFor($user),
            'reserved_at',
            $start,
            $end,
            ReservationStatus::Cancelled->value,
        );
        $saleCounts = $this->monthlyCounts(
            Sale::query()->visibleFor($user),
            'sold_at',
            $start,
            $end,
            SaleStatus::Cancelled->value,
        );

        return collect(range(0, 5))->map(function (int $index) use ($start, $leadCounts, $reservationCounts, $saleCounts): array {
            $month = $start->addMonths($index);
            $key = $month->format('Y-m');

            return [
                'label' => ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'][$month->month - 1],
                'leads' => (int) $leadCounts->get($key, 0),
                'reservations' => (int) $reservationCounts->get($key, 0),
                'sales' => (int) $saleCounts->get($key, 0),
            ];
        });
    }

    /**
     * Aggregate monthly totals in the database instead of loading every matching row.
     *
     * @return Collection<string, int>
     */
    private function monthlyCounts(
        Builder $query,
        string $dateColumn,
        CarbonImmutable $start,
        CarbonImmutable $end,
        ?string $excludedStatus = null,
    ): Collection {
        $selects = [];
        $bindings = [];

        foreach (range(0, 5) as $index) {
            $monthStart = $start->addMonths($index)->startOfMonth();
            $monthEnd = $index === 5 ? $end->addMicrosecond() : $monthStart->addMonth();
            $selects[] = "SUM(CASE WHEN {$dateColumn} >= ? AND {$dateColumn} < ? THEN 1 ELSE 0 END) AS month_{$index}";
            $bindings[] = $monthStart;
            $bindings[] = $monthEnd;
        }

        $query->whereBetween($dateColumn, [$start, $end]);

        if ($excludedStatus !== null) {
            $query->whereNot('status', $excludedStatus);
        }

        $row = $query->selectRaw(implode(', ', $selects), $bindings)->first();
        $counts = [];

        foreach (range(0, 5) as $index) {
            $counts[$start->addMonths($index)->format('Y-m')] = (int) ($row->{'month_'.$index} ?? 0);
        }

        return collect($counts);
    }

    /**
     * @return Collection<int, array{name: string, count: int, percentage: int, color: string}>
     */
    #[Computed]
    public function pipeline(): Collection
    {
        $user = $this->currentUser();
        $statuses = LeadStatus::query()
            ->where('status', 'active')
            ->orderBy('sort_order')
            ->withCount([
                'leads as visible_leads_count' => fn (Builder $query) => $query->visibleFor($user),
            ])
            ->get();
        $total = max(1, (int) $statuses->sum('visible_leads_count'));

        return $statuses->map(fn (LeadStatus $status): array => [
            'name' => $status->name,
            'count' => (int) $status->visible_leads_count,
            'percentage' => (int) round(((int) $status->visible_leads_count / $total) * 100),
            'color' => $this->safeColor($status->color),
        ]);
    }

    /**
     * @return Collection<int, array{name: string, slug: string, description: string, icon: string, is_current: bool, permissions: array<int, string>, permission_count: int}>
     */
    #[Computed]
    public function roleCards(): Collection
    {
        $user = $this->currentUser();
        $activeRoleSlug = $this->activeRole['slug'];
        $allowedSlugs = match (true) {
            $user->isAdministrador() => [UserRole::Administrador->value, UserRole::Supervisor->value, UserRole::Asesor->value],
            $user->isSupervisor() => [UserRole::Supervisor->value, UserRole::Asesor->value],
            default => [UserRole::Asesor->value],
        };

        return Role::query()
            ->with('permissions:id,name,module')
            ->whereIn('slug', $allowedSlugs)
            ->orderBy('id')
            ->get()
            ->map(fn (Role $role): array => [
                'name' => $role->name,
                'slug' => $role->slug,
                'description' => $role->description ?? '',
                'icon' => match ($role->slug) {
                    UserRole::Administrador->value => 'bi-crown',
                    UserRole::Supervisor->value => 'bi-people',
                    default => 'bi-person',
                },
                'is_current' => $role->slug === $activeRoleSlug,
                'permissions' => $role->permissions->pluck('name')->take(5)->values()->all(),
                'permission_count' => $role->permissions->count(),
            ]);
    }

    #[Computed]
    public function recentLeads(): Collection
    {
        return Lead::query()
            ->visibleFor($this->currentUser())
            ->with(['source', 'pipelineStatus', 'assignedUser'])
            ->latest('entered_at')
            ->limit(6)
            ->get();
    }

    #[Computed]
    public function recentProperties(): Collection
    {
        return Property::query()
            ->visibleFor($this->currentUser())
            ->with('type')
            ->latest()
            ->limit(6)
            ->get(['id', 'title', 'code', 'property_type_id', 'status', 'created_at']);
    }

    #[Computed]
    public function todayFollowUps(): Collection
    {
        return FollowUp::query()
            ->visibleFor($this->currentUser())
            ->with(['lead:id,full_name,phone', 'assignedUser:id,name'])
            ->where('status', FollowUpStatus::Pending->value)
            ->whereDate('scheduled_at', today())
            ->orderBy('scheduled_at')
            ->limit(6)
            ->get();
    }

    #[Computed]
    public function recentActivities(): Collection
    {
        return LeadActivity::query()
            ->whereHas('lead', fn (Builder $query) => $query->visibleFor($this->currentUser()))
            ->with(['lead:id,full_name', 'user:id,name'])
            ->latest()
            ->limit(6)
            ->get();
    }

    /**
     * @return array<int, array{label: string, description: string, value: int, icon: string, tone: string, href: string}>
     */
    #[Computed]
    public function alerts(): array
    {
        $user = $this->currentUser();

        return [
            [
                'label' => $user->isAsesor() ? 'Mis reservas pendientes' : 'Reservas pendientes',
                'description' => 'Esperan aprobación',
                'value' => Reservation::query()->visibleFor($user)
                    ->where('requires_approval', true)
                    ->where('approval_status', 'PENDING')
                    ->count(),
                'icon' => 'bi-exclamation-circle',
                'tone' => 'red',
                'href' => route('reservations.index'),
            ],
            [
                'label' => 'Por vencer hoy',
                'description' => 'Requieren seguimiento',
                'value' => Reservation::query()->visibleFor($user)
                    ->where('status', 'ACTIVE')
                    ->whereDate('expires_at', today())
                    ->count(),
                'icon' => 'bi-clock-history',
                'tone' => 'orange',
                'href' => route('reservations.index'),
            ],
            [
                'label' => 'Leads sin seguimiento',
                'description' => 'Sin próxima actividad registrada',
                'value' => Lead::query()->visibleFor($user)
                    ->where('status', 'active')
                    ->whereNull('next_follow_up_at')
                    ->count(),
                'icon' => 'bi-person-exclamation',
                'tone' => 'blue',
                'href' => route('leads.index'),
            ],
            [
                'label' => 'Propiedades sin fotos',
                'description' => 'Completa la información comercial',
                'value' => Property::query()->visibleFor($user)
                    ->whereDoesntHave('images')
                    ->count(),
                'icon' => 'bi-image',
                'tone' => 'violet',
                'href' => route('properties.index'),
            ],
        ];
    }

    private function currentUser(): User
    {
        /** @var User $user */
        $user = Auth::user();

        return $user;
    }

    /**
     * @return array{currentStart: CarbonImmutable, currentEnd: CarbonImmutable, previousStart: CarbonImmutable, previousEnd: CarbonImmutable}
     */
    private function monthWindows(): array
    {
        $currentStart = CarbonImmutable::now()->startOfMonth();

        return [
            'currentStart' => $currentStart,
            'currentEnd' => CarbonImmutable::now(),
            'previousStart' => $currentStart->subMonthNoOverflow(),
            'previousEnd' => $currentStart->subSecond(),
        ];
    }

    /**
     * @return array{value: string, positive: bool}
     */
    private function trend(int|float $current, int|float $previous): array
    {
        $change = $previous == 0
            ? ($current > 0 ? 100 : 0)
            : (($current - $previous) / $previous) * 100;

        return [
            'value' => ($change >= 0 ? '+' : '').number_format($change, 0).'%',
            'positive' => $change >= 0,
        ];
    }

    private function safeColor(?string $color): string
    {
        return is_string($color) && preg_match('/^#[0-9A-Fa-f]{6}$/', $color) === 1
            ? $color
            : '#1683e8';
    }
};
