<?php

use App\Enums\ReportType;
use App\Enums\UserStatus;
use App\Models\Role;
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

new #[Title('Usuarios')] class extends Component
{
    use ExportsModuleReports;

    private const PAGE_SIZE = 8;

    #[Url]
    public string $search = '';

    #[Url]
    public string $status = '';

    #[Url]
    public string $roleId = '';

    #[Url]
    public string $supervisorId = '';

    #[Url]
    public int $page = 1;

    public bool $showForm = false;

    public ?int $editingId = null;

    public ?int $selectedUserId = null;

    public array $form = [];

    public function mount(): void
    {
        Gate::authorize('users.view');
        Auth::user()->loadMissing('role');
        $this->resetForm();
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'status', 'roleId', 'supervisorId'], true)) {
            $this->page = 1;
        }
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->status = '';
        $this->roleId = '';
        $this->supervisorId = '';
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
            'name' => '',
            'username' => '',
            'email' => '',
            'phone' => '',
            'password' => '',
            'role_id' => Role::query()->where('slug', 'asesor')->value('id'),
            'supervisor_user_id' => null,
            'status' => UserStatus::Active->value,
        ];
    }

    public function create(): void
    {
        Gate::authorize('users.create');
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $userId): void
    {
        Gate::authorize('users.edit');
        $user = User::query()->findOrFail($userId);
        abort_unless($this->canManageUser($user), 403);

        $this->editingId = $user->id;
        $this->form = [
            'name' => $user->name,
            'username' => $user->username,
            'email' => $user->email,
            'phone' => $user->phone,
            'password' => '',
            'role_id' => $user->role_id,
            'supervisor_user_id' => $user->supervisor_user_id,
            'status' => $user->status,
        ];
        $this->showForm = true;
    }

    public function closeForm(): void
    {
        $this->showForm = false;
        $this->resetForm();
        $this->resetValidation();
    }

    public function save(): void
    {
        $user = $this->editingId ? User::query()->findOrFail($this->editingId) : null;
        $user ? Gate::authorize('users.edit') : Gate::authorize('users.create');

        if ($user instanceof User) {
            abort_unless($this->canManageUser($user), 403);
        }

        Gate::authorize('users.assign_role');

        $validated = $this->validate([
            'form.name' => ['required', 'string', 'max:160'],
            'form.username' => ['nullable', 'string', 'max:80', Rule::unique('users', 'username')->ignore($this->editingId)],
            'form.email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->editingId)],
            'form.phone' => ['nullable', 'string', 'max:30'],
            'form.password' => [$this->editingId ? 'nullable' : 'required', 'string', 'min:8'],
            'form.role_id' => ['required', 'integer', 'exists:roles,id'],
            'form.supervisor_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'form.status' => ['required', Rule::in(array_column(UserStatus::cases(), 'value'))],
        ])['form'];

        $supervisorId = $validated['supervisor_user_id'] ? (int) $validated['supervisor_user_id'] : null;
        abort_unless($supervisorId === null || $supervisorId !== (int) ($user?->id ?? 0), 422, 'Un usuario no puede ser su propio supervisor.');

        $payload = [
            'name' => $validated['name'],
            'username' => $validated['username'] ?: null,
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?: null,
            'role_id' => (int) $validated['role_id'],
            'supervisor_user_id' => $supervisorId,
            'status' => $validated['status'],
        ];

        if ($validated['password'] !== '') {
            $payload['password'] = $validated['password'];
        }

        if ($user instanceof User) {
            $user->update($payload);
            Flux::toast(variant: 'success', text: 'Usuario actualizado.');
        } else {
            User::query()->create($payload);
            Flux::toast(variant: 'success', text: 'Usuario creado.');
        }

        $this->closeForm();
    }

    public function openUser(int $userId): void
    {
        $user = $this->visibleUsersQuery()->findOrFail($userId);
        $this->selectedUserId = $user->id;
    }

    public function closeUser(): void
    {
        $this->selectedUserId = null;
    }

    public function disable(int $userId): void
    {
        Gate::authorize('users.disable');
        $user = User::query()->findOrFail($userId);
        abort_unless($this->canManageUser($user), 403);
        abort_if($user->is(Auth::user()), 422, 'No puedes desactivar tu propio usuario.');

        $user->update(['status' => UserStatus::Inactive->value]);
        Flux::toast(variant: 'success', text: 'Usuario desactivado.');
    }

    public function reactivate(int $userId): void
    {
        Gate::authorize('users.reactivate');
        $user = User::query()->findOrFail($userId);
        abort_unless($this->canManageUser($user), 403);

        $user->update(['status' => UserStatus::Active->value]);
        Flux::toast(variant: 'success', text: 'Usuario reactivado.');
    }

    public function exportUsers(string $format = 'csv'): StreamedResponse
    {
        Gate::authorize('users.view');
        $users = $this->filteredUsersQuery()->with(['role', 'supervisor'])->orderBy('name')->limit(5000)->get();

        $rows = $users->map(fn (User $user): array => [
            $user->name,
            $user->email,
            $user->phone,
            $user->role?->name ?? 'Sin rol',
            $user->supervisor?->name ?? 'Sin supervisor',
            $this->areaLabel($user),
            UserStatus::tryFrom($user->status)?->label() ?? $user->status,
            $user->last_login_at?->format('d/m/Y H:i') ?? 'Sin ingreso',
            $this->twoFactorLabel($user),
        ])->all();

        return $this->downloadModuleReport(ReportType::Summary, 'Usuarios', ['Usuario', 'Correo', 'Teléfono', 'Rol', 'Supervisor', 'Área', 'Estado', 'Último ingreso', '2FA'], $rows, $format);
    }

    #[Computed]
    public function currentRoleLabel(): string
    {
        return Auth::user()->role?->name ?? 'Asesor';
    }

    #[Computed]
    public function users(): Collection
    {
        return $this->filteredUsersQuery()
            ->with(['role', 'supervisor'])
            ->orderBy('name')
            ->forPage($this->page, self::PAGE_SIZE)
            ->get();
    }

    #[Computed]
    public function userCount(): int
    {
        return $this->filteredUsersQuery()->count();
    }

    #[Computed]
    public function totalPages(): int
    {
        return max(1, (int) ceil($this->userCount / self::PAGE_SIZE));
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
        $query = $this->visibleUsersQuery();
        $total = (clone $query)->count();
        $active = (clone $query)->where('status', UserStatus::Active->value)->count();
        $inactive = (clone $query)->where('status', UserStatus::Inactive->value)->count();
        $administrators = (clone $query)->whereHas('role', fn (Builder $roleQuery) => $roleQuery->where('slug', 'administrador'))->count();
        $advisors = (clone $query)->whereHas('role', fn (Builder $roleQuery) => $roleQuery->where('slug', 'asesor'))->count();
        $pendingInvitations = (clone $query)->whereNull('email_verified_at')->count();

        return [
            ['label' => 'Usuarios activos', 'value' => $active, 'detail' => '+'.$active.' en el equipo', 'icon' => 'bi-people', 'tone' => 'green'],
            ['label' => 'Administradores', 'value' => $administrators, 'detail' => $this->percentage($administrators, $total).' del total', 'icon' => 'bi-shield-check', 'tone' => 'blue'],
            ['label' => 'Asesores', 'value' => $advisors, 'detail' => $this->percentage($advisors, $total).' del total', 'icon' => 'bi-people-fill', 'tone' => 'violet'],
            ['label' => 'Invitaciones pendientes', 'value' => $pendingInvitations, 'detail' => 'sin verificar', 'icon' => 'bi-envelope', 'tone' => 'orange'],
            ['label' => 'Usuarios inactivos', 'value' => $inactive, 'detail' => $this->percentage($inactive, $total).' del total', 'icon' => 'bi-person-x', 'tone' => 'red'],
        ];
    }

    #[Computed]
    public function roles(): Collection
    {
        return Role::query()->where('status', 'active')->with('permissions')->orderBy('name')->get(['id', 'name', 'slug']);
    }

    #[Computed]
    public function supervisors(): Collection
    {
        return User::query()
            ->whereHas('role', fn (Builder $query) => $query->whereIn('slug', ['administrador', 'supervisor']))
            ->where('status', UserStatus::Active->value)
            ->when(Auth::user()->isSupervisor(), fn (Builder $query) => $query->where(function (Builder $teamQuery): void {
                $teamQuery->whereKey(Auth::id())->orWhere('supervisor_user_id', Auth::id());
            }))
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    #[Computed]
    public function selectedRole(): ?Role
    {
        return $this->form['role_id'] ? Role::query()->with('permissions')->find($this->form['role_id']) : null;
    }

    #[Computed]
    public function selectedUser(): ?User
    {
        return $this->selectedUserId ? $this->visibleUsersQuery()->with(['role.permissions', 'supervisor'])->find($this->selectedUserId) : null;
    }

    #[Computed]
    public function recentUsers(): Collection
    {
        return $this->visibleUsersQuery()->with('role')->latest('updated_at')->limit(5)->get();
    }

    #[Computed]
    public function alerts(): array
    {
        $query = $this->visibleUsersQuery();

        return [
            ['label' => 'Invitaciones pendientes', 'description' => 'Usuarios que aún no verifican su correo', 'value' => (clone $query)->whereNull('email_verified_at')->count(), 'icon' => 'bi-envelope', 'tone' => 'orange'],
            ['label' => 'Usuarios sin supervisor', 'description' => 'Asesores que requieren asignación', 'value' => (clone $query)->whereNull('supervisor_user_id')->whereHas('role', fn (Builder $roleQuery) => $roleQuery->where('slug', 'asesor'))->count(), 'icon' => 'bi-people', 'tone' => 'violet'],
            ['label' => 'Sin acceso reciente', 'description' => 'No han ingresado en los últimos 30 días', 'value' => (clone $query)->where('status', UserStatus::Active->value)->where(function (Builder $loginQuery): void {
                $loginQuery->whereNull('last_login_at')->orWhere('last_login_at', '<', now()->subDays(30));
            })->count(), 'icon' => 'bi-clock', 'tone' => 'blue'],
            ['label' => 'Sin 2FA configurado', 'description' => 'Se recomienda activar la verificación en 2 pasos', 'value' => (clone $query)->where('status', UserStatus::Active->value)->whereNull('two_factor_confirmed_at')->count(), 'icon' => 'bi-shield-check', 'tone' => 'green'],
            ['label' => 'Usuarios inactivos', 'description' => 'Revisa estado y permisos de acceso', 'value' => (clone $query)->where('status', UserStatus::Inactive->value)->count(), 'icon' => 'bi-person-x', 'tone' => 'red'],
        ];
    }

    public function roleClass(?string $slug): string
    {
        return match ($slug) {
            'administrador' => 'is-admin',
            'supervisor' => 'is-supervisor',
            default => 'is-advisor',
        };
    }

    public function userStatusClass(string $status): string
    {
        return $status === UserStatus::Active->value ? 'is-active' : 'is-inactive';
    }

    public function twoFactorLabel(User $user): string
    {
        return filled($user->two_factor_confirmed_at) ? 'Activado' : 'Pendiente';
    }

    public function areaLabel(User $user): string
    {
        return match ($user->role?->slug) {
            'administrador' => 'Administración',
            'supervisor' => 'Comercial',
            default => 'Ventas',
        };
    }

    public function displayLastLogin(User $user): string
    {
        if ($user->last_login_at === null) {
            return 'Sin ingreso';
        }

        return $user->last_login_at->isToday() ? 'Hoy, '.$user->last_login_at->format('H:i') : $user->last_login_at->format('d/m/Y H:i');
    }

    private function visibleUsersQuery(): Builder
    {
        $user = Auth::user();

        return User::query()
            ->when($user->isSupervisor(), fn (Builder $query) => $query->where(function (Builder $scopeQuery) use ($user): void {
                $scopeQuery->whereKey($user->id)->orWhere('supervisor_user_id', $user->id);
            }))
            ->when($user->isAsesor(), fn (Builder $query) => $query->whereKey($user->id));
    }

    private function filteredUsersQuery(): Builder
    {
        return $this->visibleUsersQuery()
            ->when(trim($this->search) !== '', function (Builder $query): void {
                $search = trim($this->search);
                $query->where(function (Builder $searchQuery) use ($search): void {
                    $searchQuery->where('name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%')
                        ->orWhere('username', 'like', '%'.$search.'%')
                        ->orWhere('phone', 'like', '%'.$search.'%');
                });
            })
            ->when($this->status !== '', fn (Builder $query) => $query->where('status', $this->status))
            ->when($this->roleId !== '', fn (Builder $query) => $query->where('role_id', (int) $this->roleId))
            ->when($this->supervisorId !== '', fn (Builder $query) => $query->where('supervisor_user_id', (int) $this->supervisorId));
    }

    private function canManageUser(User $target): bool
    {
        $user = Auth::user();

        return $user->isAdministrador()
            || $target->is($user)
            || ($user->isSupervisor() && (int) $target->supervisor_user_id === (int) $user->id);
    }

    private function percentage(int $value, int $total): string
    {
        return $total > 0 ? round(($value / $total) * 100).'%' : '0%';
    }
};
