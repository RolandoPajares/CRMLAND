<?php

use App\Enums\ReportType;
use App\Models\AuditLog;
use App\Models\Permission;
use App\Models\Role;
use App\Support\Reports\ExportsModuleReports;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

new #[Title('Permisos')] class extends Component
{
    use ExportsModuleReports;

    public string $search = '';

    public string $moduleFilter = '';

    public string $typeFilter = '';

    public string $roleFilter = '';

    public string $statusFilter = 'active';

    public ?int $selectedPermissionId = null;

    public bool $showForm = false;

    public ?int $editingPermissionId = null;

    /**
     * @var array{name: string, slug: string, description: string, module: string}
     */
    public array $form = [
        'name' => '',
        'slug' => '',
        'description' => '',
        'module' => '',
    ];

    public function mount(): void
    {
        Gate::authorize('permissions.view');

        $this->selectedPermissionId = $this->allPermissions->first()?->getKey();
    }

    public function selectPermission(int $permissionId): void
    {
        if ($this->filteredPermissions->contains('id', $permissionId)) {
            $this->selectedPermissionId = $permissionId;
        }
    }

    public function updatedSearch(): void
    {
        $this->keepSelectionVisible();
    }

    public function updatedModuleFilter(): void
    {
        $this->keepSelectionVisible();
    }

    public function updatedTypeFilter(): void
    {
        $this->keepSelectionVisible();
    }

    public function updatedRoleFilter(): void
    {
        $this->keepSelectionVisible();
    }

    public function updatedStatusFilter(): void
    {
        $this->keepSelectionVisible();
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'moduleFilter', 'typeFilter', 'roleFilter']);
        $this->statusFilter = 'active';
        $this->keepSelectionVisible();
    }

    public function createPermission(): void
    {
        $this->assertCanManagePermissions();
        $this->resetPermissionForm();
        $this->showForm = true;
    }

    public function editPermission(int $permissionId): void
    {
        $this->assertCanManagePermissions();

        $permission = Permission::query()->findOrFail($permissionId);

        $this->editingPermissionId = $permission->getKey();
        $this->form = [
            'name' => $permission->name,
            'slug' => $permission->slug,
            'description' => $permission->description ?? '',
            'module' => $permission->module,
        ];
        $this->resetValidation();
        $this->showForm = true;
    }

    public function savePermission(): void
    {
        $this->assertCanManagePermissions();

        $validated = $this->validate([
            'form.name' => ['required', 'string', 'max:140'],
            'form.slug' => [
                'required',
                'string',
                'max:120',
                'regex:/^[a-z0-9]+(?:[._-][a-z0-9]+)*$/',
                Rule::unique('permissions', 'slug')->ignore($this->editingPermissionId),
            ],
            'form.description' => ['nullable', 'string', 'max:500'],
            'form.module' => ['required', 'string', 'max:80'],
        ]);

        $permission = $this->editingPermissionId
            ? Permission::query()->findOrFail($this->editingPermissionId)
            : new Permission;

        $permission->fill([
            'name' => $validated['form']['name'],
            'slug' => $validated['form']['slug'],
            'description' => $validated['form']['description'] ?: null,
            'module' => $validated['form']['module'],
        ]);
        $permission->save();

        $selectedId = $permission->getKey();
        $wasEditing = $this->editingPermissionId !== null;
        $this->selectedPermissionId = $selectedId;
        $this->showForm = false;
        $this->resetPermissionForm();
        session()->flash('permission-status', $wasEditing ? 'Permiso actualizado correctamente.' : 'Permiso creado correctamente.');
    }

    public function deletePermission(int $permissionId): void
    {
        $this->assertCanManagePermissions();

        $permission = Permission::query()->withCount('roles')->findOrFail($permissionId);

        if ($permission->roles_count > 0) {
            session()->flash('permission-error', 'No puedes eliminar un permiso que todavía está vinculado a un rol.');

            return;
        }

        $permission->delete();
        $this->selectedPermissionId = $this->filteredPermissions->first()?->getKey();
        session()->flash('permission-status', 'Permiso eliminado correctamente.');
    }

    public function closePermissionForm(): void
    {
        $this->showForm = false;
        $this->resetPermissionForm();
    }

    public function exportPermissions(string $format = 'csv'): StreamedResponse
    {
        Gate::authorize('permissions.view');

        $permissions = $this->filteredPermissions;

        $rows = $permissions->map(fn (Permission $permission): array => [
            $permission->name,
            $permission->slug,
            $permission->module,
            $this->permissionType($permission)['label'],
            $permission->roles_count,
            'Activo',
        ])->all();

        return $this->downloadModuleReport(ReportType::Summary, 'Permisos', ['Nombre', 'Slug', 'Módulo', 'Tipo', 'Roles vinculados', 'Estado'], $rows, $format);
    }

    #[Computed]
    public function allPermissions(): Collection
    {
        $query = Permission::query()
            ->withCount('roles')
            ->with(['roles' => fn ($query) => $query->select('roles.id', 'roles.name', 'roles.slug', 'roles.status')])
            ->orderBy('module')
            ->orderBy('name');

        if (! $this->canManagePermissions()) {
            $query->whereHas('roles', fn ($roleQuery) => $roleQuery->whereKey(Auth::user()?->role_id));
        }

        return $query->get();
    }

    #[Computed]
    public function filteredPermissions(): Collection
    {
        $search = Str::lower(trim($this->search));

        return $this->allPermissions
            ->filter(function (Permission $permission) use ($search): bool {
                if ($search !== '' && ! Str::contains(Str::lower(implode(' ', [$permission->name, $permission->slug, $permission->module, $permission->description])), $search)) {
                    return false;
                }

                if ($this->moduleFilter !== '' && $permission->module !== $this->moduleFilter) {
                    return false;
                }

                if ($this->typeFilter !== '' && $this->permissionType($permission)['value'] !== $this->typeFilter) {
                    return false;
                }

                if ($this->roleFilter !== '' && ! $permission->roles->contains('id', (int) $this->roleFilter)) {
                    return false;
                }

                return $this->statusFilter !== 'inactive';
            })
            ->values();
    }

    #[Computed]
    public function moduleOptions(): Collection
    {
        return $this->allPermissions
            ->groupBy('module')
            ->map(function (Collection $permissions, string $module): array {
                return [
                    'name' => $module,
                    'count' => $permissions->count(),
                    'roles' => $permissions->flatMap(fn (Permission $permission): Collection => $permission->roles->pluck('id'))->unique()->count(),
                    'meta' => $this->moduleMeta($module),
                ];
            })
            ->sortBy('name')
            ->values();
    }

    #[Computed]
    public function roles(): Collection
    {
        $query = Role::query()
            ->where('status', 'active')
            ->withCount('permissions')
            ->orderBy('name');

        if (! $this->canManagePermissions()) {
            $query->whereKey(Auth::user()?->role_id);
        }

        return $query->get(['id', 'name', 'slug', 'status']);
    }

    #[Computed]
    public function selectedPermission(): ?Permission
    {
        return $this->allPermissions->firstWhere('id', $this->selectedPermissionId)
            ?? $this->filteredPermissions->first();
    }

    #[Computed]
    public function metrics(): array
    {
        $permissions = $this->allPermissions;

        return [
            'modules' => $permissions->pluck('module')->unique()->count(),
            'total' => $permissions->count(),
            'critical' => $permissions->filter(fn (Permission $permission): bool => $this->isCritical($permission))->count(),
            'roles' => $permissions->flatMap(fn (Permission $permission): Collection => $permission->roles->pluck('id'))->unique()->count(),
        ];
    }

    #[Computed]
    public function recentActivity(): Collection
    {
        return AuditLog::query()
            ->where(function ($query): void {
                $query
                    ->whereIn('module', ['Permisos', 'Roles', 'permissions', 'roles'])
                    ->orWhereIn('action', ['permission.created', 'permission.updated', 'permission.deleted', 'role.permission.updated']);
            })
            ->with('actor:id,name')
            ->latest('created_at')
            ->limit(6)
            ->get();
    }

    #[Computed]
    public function unassignedPermissions(): int
    {
        return $this->allPermissions->filter(fn (Permission $permission): bool => $permission->roles_count === 0)->count();
    }

    public function canManagePermissions(): bool
    {
        return Auth::user()?->isAdministrador() ?? false;
    }

    public function permissionType(Permission $permission): array
    {
        $action = Str::afterLast($permission->slug, '.');

        return match (true) {
            $action === 'view' => ['value' => 'view', 'label' => 'Ver', 'icon' => 'bi-eye', 'tone' => 'blue'],
            $action === 'create' => ['value' => 'create', 'label' => 'Crear', 'icon' => 'bi-plus-circle', 'tone' => 'green'],
            $action === 'edit' => ['value' => 'edit', 'label' => 'Editar', 'icon' => 'bi-pencil-square', 'tone' => 'purple'],
            in_array($action, ['delete', 'disable', 'delete_images'], true) => ['value' => 'critical', 'label' => 'Crítico', 'icon' => 'bi-shield-exclamation', 'tone' => 'red'],
            in_array($action, ['assign', 'assign_role', 'assign_lead'], true) => ['value' => 'assign', 'label' => 'Asignar', 'icon' => 'bi-person-plus', 'tone' => 'amber'],
            default => ['value' => 'manage', 'label' => 'Gestionar', 'icon' => 'bi-sliders', 'tone' => 'slate'],
        };
    }

    public function moduleMeta(string $module): array
    {
        return match (Str::lower($module)) {
            'dashboard' => ['icon' => 'bi-grid-1x2', 'tone' => 'blue'],
            'leads' => ['icon' => 'bi-people', 'tone' => 'amber'],
            'pipeline' => ['icon' => 'bi-kanban', 'tone' => 'cyan'],
            'propiedades' => ['icon' => 'bi-house', 'tone' => 'green'],
            'seguimientos' => ['icon' => 'bi-check2-square', 'tone' => 'blue'],
            'calendario', 'citas' => ['icon' => 'bi-calendar3', 'tone' => 'purple'],
            'reservas' => ['icon' => 'bi-bookmark-check', 'tone' => 'red'],
            'ventas' => ['icon' => 'bi-cash-stack', 'tone' => 'green'],
            'comisiones' => ['icon' => 'bi-percent', 'tone' => 'amber'],
            'reportes' => ['icon' => 'bi-bar-chart', 'tone' => 'purple'],
            'usuarios' => ['icon' => 'bi-person-badge', 'tone' => 'blue'],
            'roles', 'permisos' => ['icon' => 'bi-shield-check', 'tone' => 'red'],
            'configuracion' => ['icon' => 'bi-gear', 'tone' => 'slate'],
            'notificaciones' => ['icon' => 'bi-bell', 'tone' => 'red'],
            'automatizaciones' => ['icon' => 'bi-lightning-charge', 'tone' => 'purple'],
            'notas' => ['icon' => 'bi-sticky', 'tone' => 'cyan'],
            default => ['icon' => 'bi-grid', 'tone' => 'slate'],
        };
    }

    public function roleTone(Role $role): string
    {
        return match ($role->slug) {
            'administrador' => 'blue',
            'supervisor' => 'cyan',
            'asesor' => 'green',
            default => 'purple',
        };
    }

    private function keepSelectionVisible(): void
    {
        if (! $this->filteredPermissions->contains('id', $this->selectedPermissionId)) {
            $this->selectedPermissionId = $this->filteredPermissions->first()?->getKey();
        }
    }

    public function isCritical(Permission $permission): bool
    {
        return $this->permissionType($permission)['value'] === 'critical';
    }

    private function assertCanManagePermissions(): void
    {
        abort_unless($this->canManagePermissions(), 403);
    }

    private function resetPermissionForm(): void
    {
        $this->editingPermissionId = null;
        $this->form = [
            'name' => '',
            'slug' => '',
            'description' => '',
            'module' => '',
        ];
        $this->resetValidation();
    }
};
