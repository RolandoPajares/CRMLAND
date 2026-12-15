<?php

use App\Models\CrmNotification;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Title('Notificaciones')] class extends Component
{
    #[Url]
    public string $search = '';

    #[Url]
    public string $status = '';

    #[Url]
    public string $type = '';

    #[Url]
    public string $priority = '';

    #[Url]
    public string $dateRange = '';

    #[Url]
    public string $userId = '';

    public string $quickFilter = '';

    public function mount(): void
    {
        Gate::authorize('notifications.view');
        Auth::user()->loadMissing('role');
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->status = '';
        $this->type = '';
        $this->priority = '';
        $this->dateRange = '';
        $this->userId = '';
        $this->quickFilter = '';
    }

    public function quickFilter(string $filter): void
    {
        $this->resetFilters();
        $this->quickFilter = $filter;

        match ($filter) {
            'unread' => $this->status = 'UNREAD',
            'critical' => $this->priority = 'critical',
            'today' => $this->dateRange = 'today',
            'automatic' => null,
            'archived' => $this->status = 'ARCHIVED',
            default => null,
        };
    }

    public function markRead(int $notificationId): void
    {
        $this->ownedNotification($notificationId)->update([
            'status' => 'READ',
            'read_at' => now(),
        ]);
    }

    public function archive(int $notificationId): void
    {
        $this->ownedNotification($notificationId)->update([
            'status' => 'ARCHIVED',
            'read_at' => now(),
        ]);
    }

    public function markAllRead(): void
    {
        CrmNotification::query()
            ->where('user_id', Auth::id())
            ->where('status', 'UNREAD')
            ->update([
                'status' => 'READ',
                'read_at' => now(),
            ]);
    }

    #[Computed]
    public function notifications(): Collection
    {
        $notifications = $this->filteredNotificationsQuery()
            ->latest('created_at')
            ->limit(250)
            ->get();

        if ($this->priority !== '') {
            $notifications = $notifications
                ->filter(fn (CrmNotification $notification): bool => $this->notificationMeta($notification->type)['priority'] === $this->priority)
                ->values();
        }

        if ($this->quickFilter === 'automatic') {
            $notifications = $notifications
                ->filter(fn (CrmNotification $notification): bool => $this->notificationMeta($notification->type)['automatic'])
                ->values();
        }

        return $notifications;
    }

    #[Computed]
    public function groupedNotifications(): Collection
    {
        return $this->notifications->groupBy(fn (CrmNotification $notification): string => $this->dateGroup($notification));
    }

    #[Computed]
    public function metrics(): array
    {
        $notifications = $this->visibleNotificationsQuery()
            ->get(['id', 'type', 'status', 'created_at']);

        return [
            'unread' => $notifications->where('status', 'UNREAD')->count(),
            'critical' => $notifications
                ->filter(fn (CrmNotification $notification): bool => $notification->status === 'UNREAD' && $this->notificationMeta($notification->type)['priority'] === 'critical')
                ->count(),
            'today' => $notifications
                ->filter(fn (CrmNotification $notification): bool => $notification->created_at?->isToday() === true)
                ->count(),
            'automatic' => $notifications
                ->filter(fn (CrmNotification $notification): bool => $this->notificationMeta($notification->type)['automatic'])
                ->count(),
            'archived' => $notifications->where('status', 'ARCHIVED')->count(),
        ];
    }

    #[Computed]
    public function typeOptions(): array
    {
        $types = [
            'LEAD_ASSIGNED',
            'LEAD_CREATED',
            'FOLLOW_UP_DUE',
            'RESERVATION_EXPIRING',
            'SALE_REGISTERED',
            'SALE_PENDING_SIGNATURE',
            'USER_INVITATION',
            'SECURITY_ALERT',
            'PROPERTY_MISSING_PHOTOS',
            'COMMISSION_PENDING',
            'SYSTEM_UPDATE',
        ];

        $databaseTypes = $this->visibleNotificationsQuery()
            ->select('type')
            ->distinct()
            ->orderBy('type')
            ->pluck('type')
            ->all();

        return collect([...$types, ...$databaseTypes])
            ->filter()
            ->unique()
            ->mapWithKeys(fn (string $notificationType): array => [
                $notificationType => $this->notificationMeta($notificationType)['label'],
            ])
            ->all();
    }

    #[Computed]
    public function users(): Collection
    {
        $user = Auth::user();
        $query = User::query()->with('role')->where('status', 'active')->orderBy('name');

        if ($user->isAdministrador()) {
            return $query->get();
        }

        if ($user->isSupervisor()) {
            return $query
                ->where(fn (Builder $teamQuery): Builder => $teamQuery
                    ->whereKey($user->getKey())
                    ->orWhere('supervisor_user_id', $user->getKey()))
                ->get();
        }

        return $query->whereKey($user->getKey())->get();
    }

    #[Computed]
    public function alerts(): Collection
    {
        return $this->visibleNotificationsQuery()
            ->with(['lead', 'user.role'])
            ->where('status', 'UNREAD')
            ->latest('created_at')
            ->limit(100)
            ->get()
            ->filter(fn (CrmNotification $notification): bool => in_array($this->notificationMeta($notification->type)['priority'], ['critical', 'high'], true))
            ->take(4)
            ->values();
    }

    #[Computed]
    public function roleScope(): array
    {
        $user = Auth::user();

        return match (true) {
            $user->isAdministrador() => ['label' => 'Administrador', 'description' => 'Todas las alertas del sistema y del equipo'],
            $user->isSupervisor() => ['label' => 'Supervisor', 'description' => 'Alertas propias y de tu equipo asignado'],
            default => ['label' => 'Asesor', 'description' => 'Alertas y recordatorios de tu operación'],
        };
    }

    public function notificationMeta(?string $type): array
    {
        $key = Str::upper((string) $type);

        if (Str::contains($key, ['SECURITY', 'SEGURIDAD'])) {
            return ['label' => 'Alerta de seguridad', 'module' => 'Sistema', 'icon' => 'bi-shield-fill-exclamation', 'tone' => 'red', 'priority' => 'critical', 'priorityLabel' => 'Crítica', 'automatic' => true];
        }

        if (Str::contains($key, ['RESERVATION', 'RESERVA', 'EXPIR'])) {
            return ['label' => 'Reserva por vencer', 'module' => 'Reservas', 'icon' => 'bi-alarm', 'tone' => 'red', 'priority' => 'critical', 'priorityLabel' => 'Crítica', 'automatic' => true];
        }

        if (Str::contains($key, ['FOLLOW', 'SEGUIMIENTO'])) {
            return ['label' => 'Seguimiento vencido', 'module' => 'Seguimientos', 'icon' => 'bi-check2-circle', 'tone' => 'green', 'priority' => 'high', 'priorityLabel' => 'Alta', 'automatic' => true];
        }

        if (Str::contains($key, ['LEAD'])) {
            return ['label' => 'Nuevo lead asignado', 'module' => 'Leads', 'icon' => 'bi-person-plus-fill', 'tone' => 'blue', 'priority' => 'high', 'priorityLabel' => 'Alta', 'automatic' => false];
        }

        if (Str::contains($key, ['SALE', 'VENTA', 'SIGNATURE', 'FIRMA'])) {
            return ['label' => 'Documento pendiente de firma', 'module' => 'Ventas', 'icon' => 'bi-file-earmark-text-fill', 'tone' => 'purple', 'priority' => 'high', 'priorityLabel' => 'Alta', 'automatic' => false];
        }

        if (Str::contains($key, ['USER', 'USUARIO', 'INVIT'])) {
            return ['label' => 'Invitación de usuario pendiente', 'module' => 'Usuarios', 'icon' => 'bi-people-fill', 'tone' => 'amber', 'priority' => 'medium', 'priorityLabel' => 'Media', 'automatic' => false];
        }

        if (Str::contains($key, ['PROPERTY', 'PROPIEDAD', 'PHOTO', 'FOTO'])) {
            return ['label' => 'Propiedad requiere información', 'module' => 'Propiedades', 'icon' => 'bi-images', 'tone' => 'purple', 'priority' => 'medium', 'priorityLabel' => 'Media', 'automatic' => false];
        }

        if (Str::contains($key, ['COMMISSION', 'COMISION'])) {
            return ['label' => 'Comisión pendiente de aprobación', 'module' => 'Comisiones', 'icon' => 'bi-percent', 'tone' => 'purple', 'priority' => 'medium', 'priorityLabel' => 'Media', 'automatic' => false];
        }

        return ['label' => Str::headline(str_replace(['_', '-'], ' ', $key ?: 'Notificación')), 'module' => 'Sistema', 'icon' => 'bi-megaphone-fill', 'tone' => 'slate', 'priority' => 'low', 'priorityLabel' => 'Baja', 'automatic' => true];
    }

    public function priorityClass(string $priority): string
    {
        return match ($priority) {
            'critical' => 'is-critical',
            'high' => 'is-high',
            'medium' => 'is-medium',
            default => 'is-low',
        };
    }

    public function isOwner(CrmNotification $notification): bool
    {
        return (int) $notification->user_id === (int) Auth::id();
    }

    private function filteredNotificationsQuery(): Builder
    {
        return $this->visibleNotificationsQuery()
            ->with(['lead', 'user.role'])
            ->when($this->status !== '', fn (Builder $query): Builder => $query->where('status', $this->status))
            ->when($this->type !== '', fn (Builder $query): Builder => $query->where('type', $this->type))
            ->when($this->userId !== '', fn (Builder $query): Builder => $query->where('user_id', (int) $this->userId))
            ->when($this->search !== '', function (Builder $query): void {
                $search = '%'.$this->search.'%';
                $query->where(function (Builder $searchQuery) use ($search): void {
                    $searchQuery
                        ->where('title', 'like', $search)
                        ->orWhere('body', 'like', $search)
                        ->orWhere('type', 'like', $search)
                        ->orWhereHas('user', fn (Builder $userQuery): Builder => $userQuery->where('name', 'like', $search)->orWhere('email', 'like', $search))
                        ->orWhereHas('lead', fn (Builder $leadQuery): Builder => $leadQuery->where('full_name', 'like', $search));
                });
            })
            ->when($this->dateRange === 'today', fn (Builder $query): Builder => $query->whereDate('created_at', today()))
            ->when($this->dateRange === 'week', fn (Builder $query): Builder => $query->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()]))
            ->when($this->dateRange === 'month', fn (Builder $query): Builder => $query->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()]))
            ->when($this->quickFilter === 'automatic', fn (Builder $query): Builder => $query->where(function (Builder $automaticQuery): void {
                $automaticQuery
                    ->where('type', 'like', '%SYSTEM%')
                    ->orWhere('type', 'like', '%SECURITY%')
                    ->orWhere('type', 'like', '%RESERVATION%')
                    ->orWhere('type', 'like', '%FOLLOW%');
            }));
    }

    private function visibleNotificationsQuery(): Builder
    {
        $user = Auth::user();
        $query = CrmNotification::query();

        if ($user->isAdministrador()) {
            return $query;
        }

        if ($user->isSupervisor()) {
            return $query->whereIn('user_id', User::query()
                ->whereKey($user->getKey())
                ->orWhere('supervisor_user_id', $user->getKey())
                ->pluck('id'));
        }

        return $query->where('user_id', $user->getKey());
    }

    private function ownedNotification(int $notificationId): CrmNotification
    {
        return CrmNotification::query()
            ->where('user_id', Auth::id())
            ->whereKey($notificationId)
            ->firstOrFail();
    }

    private function dateGroup(CrmNotification $notification): string
    {
        if ($notification->created_at?->isToday()) {
            return 'Hoy';
        }

        if ($notification->created_at?->isYesterday()) {
            return 'Ayer';
        }

        return $notification->created_at?->translatedFormat('l, d \d\e F \d\e Y') ?? 'Sin fecha';
    }
};
