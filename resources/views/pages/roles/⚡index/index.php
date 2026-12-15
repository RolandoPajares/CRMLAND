<?php

use App\Enums\RecordStatus;
use App\Models\Permission;
use App\Models\Role;
use Flux\Flux;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Roles y permisos')] class extends Component
{
    public ?int $selectedRoleId = null;

    public array $permissionIds = [];

    public string $permissionSearch = '';

    public bool $selectAllPermissions = false;

    public bool $showForm = false;

    public ?int $editingRoleId = null;

    public array $form = [];

    public function mount(): void
    {
        Gate::authorize('roles.view');
        $this->selectedRoleId = $this->visibleRolesQuery()->orderBy('id')->value('id');
        $this->resetRoleForm();
        $this->loadRolePermissions();
    }

    public function selectRole(int $roleId): void
    {
        abort_unless($this->visibleRolesQuery()->whereKey($roleId)->exists(), 404);
        $this->selectedRoleId = $roleId;
        $this->loadRolePermissions();
    }

    public function toggleAllPermissions(): void
    {
        Gate::authorize('roles.edit');
        $this->selectAllPermissions = ! $this->selectAllPermissions;
        $this->permissionIds = $this->selectAllPermissions
            ? $this->allPermissionIds()->all()
            : [];
    }

    public function savePermissions(): void
    {
        Gate::authorize('roles.edit');
        $role = $this->visibleRolesQuery()->findOrFail($this->selectedRoleId);
        $role->permissions()->sync(
            collect($this->permissionIds)
                ->mapWithKeys(fn (int|string $permissionId): array => [
                    (int) $permissionId => ['created_at' => now()],
                ])
                ->all(),
        );

        $this->selectAllPermissions = count($this->permissionIds) === Permission::query()->count();
        Flux::toast(variant: 'success', text: 'Permisos del rol actualizados.');
    }

    public function createRole(): void
    {
        Gate::authorize('roles.create');
        $this->resetRoleForm();
        $this->showForm = true;
    }

    public function editRole(int $roleId): void
    {
        Gate::authorize('roles.edit');
        $role = $this->visibleRolesQuery()->findOrFail($roleId);
        $this->editingRoleId = $role->id;
        $this->form = [
            'name' => $role->name,
            'slug' => $role->slug,
            'description' => $role->description ?? '',
            'status' => $role->status,
        ];
        $this->showForm = true;
    }

    public function duplicateRole(int $roleId): void
    {
        Gate::authorize('roles.create');
        $role = $this->visibleRolesQuery()->with('permissions')->findOrFail($roleId);
        $name = $role->name.' copia';
        $slug = Str::slug($name);
        $suffix = 2;

        while (Role::query()->where('slug', $slug)->exists()) {
            $slug = Str::slug($name).'-'.$suffix;
            $suffix++;
        }

        $duplicate = Role::query()->create([
            'name' => $name,
            'slug' => $slug,
            'description' => $role->description,
            'status' => RecordStatus::Active->value,
        ]);
        $duplicate->permissions()->sync($role->permissions->pluck('id')->mapWithKeys(fn (int $id): array => [$id => ['created_at' => now()]])->all());
        $this->selectedRoleId = $duplicate->id;
        $this->loadRolePermissions();
        Flux::toast(variant: 'success', text: 'Rol duplicado correctamente.');
    }

    public function saveRole(): void
    {
        $role = $this->editingRoleId ? $this->visibleRolesQuery()->findOrFail($this->editingRoleId) : null;
        $role ? Gate::authorize('roles.edit') : Gate::authorize('roles.create');

        $validated = $this->validate([
            'form.name' => ['required', 'string', 'max:120'],
            'form.slug' => ['required', 'alpha_dash', 'max:80', Rule::unique('roles', 'slug')->ignore($this->editingRoleId)],
            'form.description' => ['nullable', 'string', 'max:500'],
            'form.status' => ['required', Rule::in([RecordStatus::Active->value, RecordStatus::Inactive->value])],
        ])['form'];

        if ($role instanceof Role) {
            $role->update($validated);
            $this->selectedRoleId = $role->id;
            Flux::toast(variant: 'success', text: 'Rol actualizado.');
        } else {
            $role = Role::query()->create($validated);
            $this->selectedRoleId = $role->id;
            Flux::toast(variant: 'success', text: 'Rol creado.');
        }

        $this->closeRoleForm();
        $this->loadRolePermissions();
    }

    public function deactivateRole(int $roleId): void
    {
        Gate::authorize('roles.delete');
        $role = $this->visibleRolesQuery()->findOrFail($roleId);
        abort_if(in_array($role->slug, ['administrador', 'supervisor', 'asesor'], true), 422, 'Los roles del sistema no se pueden desactivar.');
        $role->update(['status' => RecordStatus::Inactive->value]);
        Flux::toast(variant: 'success', text: 'Rol desactivado.');
    }

    public function closeRoleForm(): void
    {
        $this->showForm = false;
        $this->resetRoleForm();
        $this->resetValidation();
    }

    #[Computed]
    public function roles(): Collection
    {
        return $this->visibleRolesQuery()
            ->withCount('users')
            ->with('permissions')
            ->orderBy('id')
            ->get();
    }

    #[Computed]
    public function selectedRole(): ?Role
    {
        return $this->selectedRoleId
            ? $this->visibleRolesQuery()->withCount('users')->with(['permissions', 'users' => fn ($query) => $query->with('role')->orderBy('name')->limit(8)])->find($this->selectedRoleId)
            : null;
    }

    #[Computed]
    public function permissionsByModule(): Collection
    {
        return Permission::query()
            ->when($this->permissionSearch !== '', fn (Builder $query): Builder => $query->where(function (Builder $searchQuery): void {
                $term = '%'.$this->permissionSearch.'%';
                $searchQuery->where('name', 'like', $term)->orWhere('slug', 'like', $term)->orWhere('module', 'like', $term);
            }))
            ->orderBy('module')
            ->orderBy('name')
            ->get()
            ->groupBy('module');
    }

    #[Computed]
    public function metrics(): array
    {
        $roles = $this->roles;
        $systemSlugs = ['administrador', 'supervisor', 'asesor'];

        return [
            'active' => $roles->where('status', RecordStatus::Active->value)->count(),
            'users' => $roles->sum('users_count'),
            'permissions' => Permission::query()->count(),
            'custom' => $roles->whereNotIn('slug', $systemSlugs)->count(),
        ];
    }

    #[Computed]
    public function recentRoles(): Collection
    {
        return $this->visibleRolesQuery()
            ->withCount(['users', 'permissions'])
            ->orderByDesc('updated_at')
            ->limit(5)
            ->get();
    }

    #[Computed]
    public function roleScope(): array
    {
        $user = Auth::user();

        return match (true) {
            $user->isAdministrador() => ['label' => 'Administrador', 'description' => 'Gestiona roles, permisos y configuración global.'],
            $user->isSupervisor() => ['label' => 'Supervisor', 'description' => 'Consulta los perfiles que aplican a tu equipo.'],
            default => ['label' => 'Asesor', 'description' => 'Consulta los permisos activos de tu rol.'],
        };
    }

    public function roleType(Role $role): string
    {
        return in_array($role->slug, ['administrador', 'supervisor', 'asesor'], true) ? 'Sistema' : 'Personalizado';
    }

    public function roleClass(Role $role): string
    {
        return match ($role->slug) {
            'administrador' => 'is-admin',
            'supervisor' => 'is-supervisor',
            'asesor' => 'is-advisor',
            default => 'is-custom',
        };
    }

    public function moduleMeta(string $module): array
    {
        return match (Str::lower($module)) {
            'dashboard' => ['icon' => 'bi-speedometer2', 'tone' => 'blue'],
            'leads' => ['icon' => 'bi-people', 'tone' => 'blue'],
            'pipeline' => ['icon' => 'bi-funnel', 'tone' => 'cyan'],
            'propiedades' => ['icon' => 'bi-buildings', 'tone' => 'green'],
            'seguimientos' => ['icon' => 'bi-clipboard-check', 'tone' => 'green'],
            'calendario', 'citas' => ['icon' => 'bi-calendar3', 'tone' => 'purple'],
            'reservas' => ['icon' => 'bi-bookmark-star', 'tone' => 'purple'],
            'ventas' => ['icon' => 'bi-bar-chart', 'tone' => 'green'],
            'comisiones' => ['icon' => 'bi-percent', 'tone' => 'purple'],
            'reportes' => ['icon' => 'bi-file-earmark-bar-graph', 'tone' => 'blue'],
            'usuarios' => ['icon' => 'bi-person-gear', 'tone' => 'blue'],
            'roles' => ['icon' => 'bi-key', 'tone' => 'cyan'],
            'permisos' => ['icon' => 'bi-shield-check', 'tone' => 'red'],
            'configuracion' => ['icon' => 'bi-gear', 'tone' => 'slate'],
            'notificaciones' => ['icon' => 'bi-bell', 'tone' => 'purple'],
            default => ['icon' => 'bi-grid', 'tone' => 'slate'],
        };
    }

    private function allPermissionIds(): Collection
    {
        return Permission::query()->pluck('id')->map(fn (int $id): string => (string) $id);
    }

    private function resetRoleForm(): void
    {
        $this->editingRoleId = null;
        $this->form = [
            'name' => '',
            'slug' => '',
            'description' => '',
            'status' => RecordStatus::Active->value,
        ];
    }

    private function loadRolePermissions(): void
    {
        $this->permissionIds = $this->selectedRoleId
            ? $this->visibleRolesQuery()->findOrFail($this->selectedRoleId)->permissions()->pluck('permissions.id')->map(fn (int $id): string => (string) $id)->all()
            : [];
        $this->selectAllPermissions = count($this->permissionIds) === Permission::query()->count();
    }

    private function visibleRolesQuery(): Builder
    {
        $user = Auth::user();
        $query = Role::query();

        if ($user->isAdministrador()) {
            return $query;
        }

        if ($user->isSupervisor()) {
            return $query->whereIn('slug', ['supervisor', 'asesor']);
        }

        return $query->where('slug', $user->roleSlug() ?? 'asesor');
    }
};
