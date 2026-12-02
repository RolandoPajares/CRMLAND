<?php

use App\Concerns\ProfileValidationRules;
use App\Enums\FollowUpStatus;
use App\Enums\FollowUpType;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\Property;
use App\Models\Sale;
use App\Models\User;
use App\Support\Navigation\CrmNavigation;
use Flux\Flux;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

new #[Title('Mi perfil')] class extends Component
{
    use ProfileValidationRules;
    use WithFileUploads;

    public string $name = '';

    public ?string $username = null;

    public string $email = '';

    public ?string $phone = null;

    public mixed $avatar = null;

    public bool $isEditing = false;

    public bool $showSessionsModal = false;

    public string $sessionPassword = '';

    public function mount(): void
    {
        $this->fillProfileFields(Auth::user());
    }

    /**
     * @return array{
     *     summary: list<array{label: string, value: int, icon: string}>,
     *     performance: list<array{label: string, value: int, detail: string, icon: string, color: string, ratio: int}>,
     *     activities: Illuminate\Database\Eloquent\Collection<int, LeadActivity>,
     *     privileges: list<array{label: string, description: string, icon: string, route: string, allowed: bool}>
     * }
     */
    #[Computed]
    public function profileData(): array
    {
        $user = Auth::user()->loadMissing('role.permissions');
        $monthStart = now()->startOfMonth();
        $monthEnd = now();

        $monthlySales = Sale::query()
            ->visibleFor($user)
            ->whereNot('status', 'CANCELLED')
            ->whereBetween('sold_at', [$monthStart, $monthEnd])
            ->count();
        $monthlyVisits = FollowUp::query()
            ->visibleFor($user)
            ->where('type', FollowUpType::Visit->value)
            ->where('status', FollowUpStatus::Completed->value)
            ->whereBetween('completed_at', [$monthStart, $monthEnd])
            ->count();
        $monthlyLeads = Lead::query()
            ->visibleFor($user)
            ->whereBetween('entered_at', [$monthStart, $monthEnd])
            ->count();
        $monthlyMaximum = max(1, $monthlySales, $monthlyVisits, $monthlyLeads);

        return [
            'summary' => [
                [
                    'label' => 'Leads asignados',
                    'value' => Lead::query()->visibleFor($user)->count(),
                    'icon' => 'bi-people',
                ],
                [
                    'label' => 'Seguimientos activos',
                    'value' => FollowUp::query()
                        ->visibleFor($user)
                        ->where('status', FollowUpStatus::Pending->value)
                        ->count(),
                    'icon' => 'bi-check2-circle',
                ],
                [
                    'label' => 'Visitas agendadas',
                    'value' => FollowUp::query()
                        ->visibleFor($user)
                        ->where('type', FollowUpType::Visit->value)
                        ->where('status', FollowUpStatus::Pending->value)
                        ->where('scheduled_at', '>=', now())
                        ->count(),
                    'icon' => 'bi-calendar-event',
                ],
                [
                    'label' => 'Ventas del mes',
                    'value' => $monthlySales,
                    'icon' => 'bi-bar-chart-line',
                ],
            ],
            'performance' => [
                [
                    'label' => 'Ventas registradas',
                    'value' => $monthlySales,
                    'detail' => 'Este mes',
                    'icon' => 'bi-bullseye',
                    'color' => 'blue',
                    'ratio' => (int) round($monthlySales / $monthlyMaximum * 100),
                ],
                [
                    'label' => 'Visitas realizadas',
                    'value' => $monthlyVisits,
                    'detail' => 'Este mes',
                    'icon' => 'bi-people',
                    'color' => 'green',
                    'ratio' => (int) round($monthlyVisits / $monthlyMaximum * 100),
                ],
                [
                    'label' => 'Leads captados',
                    'value' => $monthlyLeads,
                    'detail' => 'Este mes',
                    'icon' => 'bi-trophy',
                    'color' => 'purple',
                    'ratio' => (int) round($monthlyLeads / $monthlyMaximum * 100),
                ],
            ],
            'activities' => LeadActivity::query()
                ->where('user_id', $user->getKey())
                ->with('lead:id,full_name')
                ->latest()
                ->limit(4)
                ->get(),
            'privileges' => [
                [
                    'label' => 'Ver leads asignados',
                    'description' => 'Consulta los leads que tienes asignados.',
                    'icon' => 'bi-people',
                    'route' => 'leads.index',
                    'allowed' => $user->hasPermission('leads.view'),
                ],
                [
                    'label' => 'Gestionar seguimientos',
                    'description' => 'Crea y actualiza seguimientos de tus leads.',
                    'icon' => 'bi-file-earmark-text',
                    'route' => 'follow-ups.index',
                    'allowed' => $user->hasPermission('followups.view')
                        && $user->hasPermission('followups.create')
                        && $user->hasPermission('followups.edit'),
                ],
                [
                    'label' => 'Gestionar agenda y visitas',
                    'description' => 'Programa visitas para tus clientes.',
                    'icon' => 'bi-calendar-event',
                    'route' => 'reservations.index',
                    'allowed' => $user->hasPermission('appointments.view')
                        && $user->hasPermission('appointments.create'),
                ],
                [
                    'label' => 'Registrar reservas',
                    'description' => 'Registra reservas desde tus oportunidades.',
                    'icon' => 'bi-house',
                    'route' => 'reservations.index',
                    'allowed' => $user->hasPermission('appointments.view')
                        && $user->hasPermission('sales.create'),
                ],
                [
                    'label' => 'Consultar comisiones',
                    'description' => 'Revisa el estado de tus comisiones.',
                    'icon' => 'bi-bar-chart-line',
                    'route' => 'commissions.index',
                    'allowed' => $user->hasPermission('commissions.view'),
                ],
                [
                    'label' => 'Ver reportes personales',
                    'description' => 'Accede a tus reportes de rendimiento.',
                    'icon' => 'bi-grid',
                    'route' => 'reports.index',
                    'allowed' => $user->hasPermission('reports.view'),
                ],
            ],
        ];
    }

    public function updateProfileInformation(): void
    {
        $user = Auth::user();

        $validated = $this->validate([
            'name' => $this->nameRules(),
            'username' => [
                'nullable',
                'string',
                'max:80',
                Rule::unique(User::class, 'username')->ignore($user->getKey()),
            ],
            'email' => $this->emailRules($user->getKey()),
            'phone' => ['nullable', 'string', 'max:30'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=2048,max_height=2048'],
        ]);

        $avatarFile = $validated['avatar'] ?? null;
        $oldAvatar = $user->avatar;
        $profile = Arr::only($validated, ['name', 'username', 'email', 'phone']);

        if ($avatarFile !== null) {
            $avatarPath = $avatarFile->store('avatars/'.$user->getKey(), 'public');

            if (! is_string($avatarPath)) {
                $this->addError('avatar', 'No se pudo guardar la imagen. Inténtalo de nuevo.');

                return;
            }

            $profile['avatar'] = $avatarPath;
        }

        $user->fill($profile);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        if ($avatarFile !== null && filled($oldAvatar) && $oldAvatar !== $user->avatar) {
            Storage::disk('public')->delete($oldAvatar);
        }

        $this->fillProfileFields($user);
        $this->avatar = null;
        $this->isEditing = false;

        Flux::toast(variant: 'success', text: 'Perfil actualizado.');
    }

    public function cancelEditing(): void
    {
        $this->fillProfileFields(Auth::user());
        $this->avatar = null;
        $this->isEditing = false;
        $this->resetValidation();
    }

    public function startEditing(): void
    {
        $this->fillProfileFields(Auth::user());
        $this->avatar = null;
        $this->resetValidation();
        $this->isEditing = true;
    }

    /** @return list<array{label: string, value: int, icon: string}> */
    #[Computed]
    public function bannerMetrics(): array
    {
        $user = Auth::user()->loadMissing('role');

        if (! $user->isAdministrador()) {
            return [
                ...$this->profileData['summary'],
                ['label' => 'Propiedades asignadas', 'value' => Property::query()->visibleFor($user)->count(), 'icon' => 'bi-buildings'],
            ];
        }

        return [
            ['label' => 'Usuarios registrados', 'value' => User::query()->count(), 'icon' => 'bi-buildings'],
            ['label' => 'Asesores activos', 'value' => User::query()->where('status', 'active')->whereHas('role', fn (Builder $query): Builder => $query->where('slug', UserRole::Asesor->value))->count(), 'icon' => 'bi-people'],
            ['label' => 'Propiedades registradas', 'value' => Property::query()->count(), 'icon' => 'bi-building'],
            ['label' => 'Leads en proceso', 'value' => Lead::query()->where('status', 'active')->count(), 'icon' => 'bi-graph-up-arrow'],
            ['label' => 'Ventas cerradas', 'value' => Sale::query()->whereNot('status', 'CANCELLED')->count(), 'icon' => 'bi-cash-coin'],
        ];
    }

    /** @return list<array{label: string, icon: string, href: string, active: string}> */
    #[Computed]
    public function availableModules(): array
    {
        return collect(app(CrmNavigation::class)->groupsFor(Auth::user()))
            ->except('Mi cuenta')
            ->flatten(1)
            ->values()
            ->all();
    }

    /** @return Collection<int, array{title: string, description: string, date: Carbon, icon: string, color: string}> */
    #[Computed]
    public function recentActivity(): Collection
    {
        $activities = $this->profileData['activities']->map(fn (LeadActivity $activity): array => [
            'title' => $activity->title,
            'description' => $activity->lead?->full_name ?? $activity->description ?? 'Actividad comercial',
            'date' => $activity->created_at,
            'icon' => 'bi-buildings',
            'color' => 'amber',
        ]);

        $audits = AuditLog::query()
            ->where('actor_user_id', Auth::id())
            ->latest()
            ->limit(8)
            ->get(['action', 'module', 'description', 'created_at'])
            ->map(fn (AuditLog $log): array => [
                'title' => Str::headline($log->action),
                'description' => $log->description ?? Str::headline($log->module),
                'date' => $log->created_at,
                'icon' => 'bi-check2-circle',
                'color' => 'blue',
            ]);

        return collect($activities->all())->concat($audits)->sortByDesc('date')->take(8)->values();
    }

    /** @return Collection<int, array{id: string, browser: string, platform: string, icon: string, ip: string, date: Carbon, current: bool}> */
    #[Computed]
    public function connectedSessions(): Collection
    {
        $sessions = config('session.driver') === 'database'
            ? DB::connection(config('session.connection'))->table(config('session.table', 'sessions'))
                ->where('user_id', Auth::id())
                ->where('last_activity', '>=', now()->subMinutes(config('session.lifetime'))->timestamp)
                ->orderByDesc('last_activity')
                ->get(['id', 'user_agent', 'ip_address', 'last_activity'])
            : collect();

        if (! $sessions->contains('id', Session::getId())) {
            $sessions->prepend((object) [
                'id' => Session::getId(),
                'user_agent' => request()->userAgent() ?? '',
                'ip_address' => request()->ip(),
                'last_activity' => now()->timestamp,
            ]);
        }

        return $sessions->map(function (object $session): array {
            $agent = $session->user_agent ?? '';
            $browser = match (true) {
                Str::contains($agent, ['Edg/', 'EdgiOS/', 'EdgA/']) => 'Edge',
                Str::contains($agent, ['Chrome/', 'CriOS/']) => 'Chrome',
                Str::contains($agent, ['Firefox/', 'FxiOS/']) => 'Firefox',
                Str::contains($agent, 'Safari/') => 'Safari',
                default => 'Navegador web',
            };

            return [
                'id' => $session->id,
                'browser' => $browser,
                'platform' => match (true) {
                    Str::contains($agent, 'Android') => 'Android',
                    Str::contains($agent, ['iPhone', 'iPad']) => 'iOS',
                    Str::contains($agent, 'Windows') => 'Windows',
                    Str::contains($agent, 'Macintosh') => 'macOS',
                    Str::contains($agent, 'Linux') => 'Linux',
                    default => 'Dispositivo',
                },
                'icon' => match ($browser) {
                    'Chrome' => 'bi-browser-chrome',
                    'Edge' => 'bi-browser-edge',
                    'Firefox' => 'bi-browser-firefox',
                    default => 'bi-display',
                },
                'ip' => $session->ip_address ?? 'Sin registro',
                'date' => Carbon::createFromTimestamp($session->last_activity, 'America/Lima'),
                'current' => $session->id === Session::getId(),
            ];
        })->sortByDesc('current')->values();
    }

    public function closeOtherSessions(): void
    {
        abort_unless(config('session.driver') === 'database', 403);

        $this->validate(['sessionPassword' => ['required', 'string', 'current_password']]);

        Auth::logoutOtherDevices($this->sessionPassword);

        DB::connection(config('session.connection'))->table(config('session.table', 'sessions'))
            ->where('user_id', Auth::id())
            ->where('id', '!=', Session::getId())
            ->delete();

        $this->reset('sessionPassword', 'showSessionsModal');
        unset($this->connectedSessions);

        Flux::toast(variant: 'success', text: 'Se cerraron las otras sesiones.');
    }

    public function resendVerificationNotification(): void
    {
        $user = Auth::user();

        if ($user->hasVerifiedEmail()) {
            $this->redirectIntended(default: route('dashboard', absolute: false));

            return;
        }

        $user->sendEmailVerificationNotification();

        Session::flash('status', 'verification-link-sent');
    }

    #[Computed]
    public function hasUnverifiedEmail(): bool
    {
        $user = Auth::user();

        return $user instanceof MustVerifyEmail && ! $user->hasVerifiedEmail();
    }

    #[Computed]
    public function showDeleteUser(): bool
    {
        $user = Auth::user();

        return ! $user instanceof MustVerifyEmail
            || ($user instanceof MustVerifyEmail && $user->hasVerifiedEmail());
    }

    private function fillProfileFields(User $user): void
    {
        $this->name = $user->name;
        $this->username = $user->username;
        $this->email = $user->email;
        $this->phone = $user->phone;
    }
};
