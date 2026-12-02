<?php

use App\Concerns\PasswordValidationRules;
use App\Models\AuditLog;
use Flux\Flux;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Actions\DisableTwoFactorAuthentication;
use Laravel\Fortify\Features;
use Laravel\Fortify\Fortify;
use Laravel\Passkeys\Actions\DeletePasskey;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Configuración de seguridad')] class extends Component
{
    use PasswordValidationRules;

    public string $current_password = '';

    public string $password = '';

    public string $password_confirmation = '';

    public bool $canManageTwoFactor = false;

    public bool $twoFactorEnabled = false;

    public bool $requiresConfirmation = false;

    #[Locked]
    public bool $canManagePasskeys = false;

    #[Locked]
    public bool $canManageSessions = false;

    #[Locked]
    public array $passkeys = [];

    public array $securityAlerts = [
        'email' => true,
        'push' => true,
        'location' => true,
    ];

    public bool $showDeleteModal = false;

    public bool $showSessionsModal = false;

    public string $sessionPassword = '';

    #[Locked]
    public ?int $deletingPasskeyId = null;

    #[Locked]
    public string $deletingPasskeyName = '';

    public function mount(DisableTwoFactorAuthentication $disableTwoFactorAuthentication): void
    {
        $user = Auth::user();
        $this->canManageTwoFactor = Features::canManageTwoFactorAuthentication();
        $this->canManageSessions = config('session.driver') === 'database';

        if ($this->canManageTwoFactor) {
            if (Fortify::confirmsTwoFactorAuthentication() && is_null($user->two_factor_confirmed_at)) {
                $disableTwoFactorAuthentication($user);
            }

            $this->twoFactorEnabled = $user->hasEnabledTwoFactorAuthentication();
            $this->requiresConfirmation = Features::optionEnabled(Features::twoFactorAuthentication(), 'confirm');
        }

        $this->canManagePasskeys = Features::canManagePasskeys();
        $this->securityAlerts = array_merge($this->securityAlerts, $user->preferences['security_alerts'] ?? []);

        if ($this->canManagePasskeys) {
            $this->loadPasskeys();
        }
    }

    public function updatePassword(): void
    {
        try {
            $validated = $this->validate([
                'current_password' => $this->currentPasswordRules(),
                'password' => $this->passwordRules(),
            ]);
        } catch (ValidationException $e) {
            $this->reset('current_password', 'password', 'password_confirmation');

            throw $e;
        }

        Auth::user()->update([
            'password' => $validated['password'],
        ]);

        $this->reset('current_password', 'password', 'password_confirmation');

        Flux::toast(variant: 'success', text: 'Contrasena actualizada.');
    }

    public function toggleSecurityAlert(string $key): void
    {
        if (! array_key_exists($key, $this->securityAlerts)) {
            return;
        }

        $this->securityAlerts[$key] = ! $this->securityAlerts[$key];
        $this->persistSecurityAlerts();
        Flux::toast(variant: 'success', text: 'Preferencias de seguridad actualizadas.');
    }

    public function loadPasskeys(): void
    {
        $this->passkeys = Auth::user()->passkeys()
            ->select(['id', 'name', 'credential', 'created_at', 'last_used_at'])
            ->latest()
            ->get()
            ->map(fn ($passkey): array => [
                'id' => $passkey->id,
                'name' => $passkey->name,
                'authenticator' => $passkey->authenticator,
                'created_at_diff' => $passkey->created_at->diffForHumans(),
                'last_used_at_diff' => $passkey->last_used_at?->diffForHumans(),
            ])
            ->toArray();
    }

    public function confirmDelete(int $passkeyId): void
    {
        $passkey = Auth::user()->passkeys()->findOrFail($passkeyId);

        $this->deletingPasskeyId = $passkey->id;
        $this->deletingPasskeyName = $passkey->name;
        $this->showDeleteModal = true;
    }

    public function deletePasskey(DeletePasskey $deletePasskey): void
    {
        if (! $this->deletingPasskeyId) {
            return;
        }

        $passkey = Auth::user()->passkeys()->findOrFail($this->deletingPasskeyId);

        $deletePasskey(Auth::user(), $passkey);

        $this->closeDeleteModal();
        $this->loadPasskeys();
        Flux::toast(variant: 'success', text: 'Llave de acceso eliminada.');
    }

    public function closeDeleteModal(): void
    {
        $this->showDeleteModal = false;
        $this->deletingPasskeyId = null;
        $this->deletingPasskeyName = '';
    }

    public function closeOtherSessions(): void
    {
        abort_unless($this->canManageSessions, 403);

        $this->validate([
            'sessionPassword' => ['required', 'string', 'current_password'],
        ]);

        Auth::logoutOtherDevices($this->sessionPassword);

        DB::connection(config('session.connection'))
            ->table(config('session.table', 'sessions'))
            ->where('user_id', Auth::id())
            ->where('id', '!=', Session::getId())
            ->delete();

        $this->reset('sessionPassword', 'showSessionsModal');
        unset($this->connectedSessions);

        Flux::toast(variant: 'success', text: 'Se cerraron las otras sesiones.');
    }

    #[On('two-factor-enabled')]
    public function onTwoFactorEnabled(): void
    {
        $this->twoFactorEnabled = true;
    }

    public function disable(DisableTwoFactorAuthentication $disableTwoFactorAuthentication): void
    {
        $disableTwoFactorAuthentication(Auth::user());
        $this->twoFactorEnabled = false;
        Flux::toast(variant: 'success', text: 'Autenticacion de dos factores desactivada.');
    }

    #[Computed]
    public function roleInfo(): array
    {
        $user = Auth::user();

        return match (true) {
            $user->isAdministrador() => ['name' => 'Administrador', 'icon' => 'bi-shield-check', 'tone' => 'blue'],
            $user->isSupervisor() => ['name' => 'Supervisor', 'icon' => 'bi-people', 'tone' => 'purple'],
            default => ['name' => 'Asesor', 'icon' => 'bi-person', 'tone' => 'green'],
        };
    }

    #[Computed]
    public function securityStatus(): array
    {
        $user = Auth::user();
        $checks = collect([
            $user->hasVerifiedEmail(),
            $this->twoFactorEnabled,
            $this->canManagePasskeys && count($this->passkeys) > 0,
        ])->filter()->count();

        return match ($checks) {
            3 => ['label' => 'Protegida', 'description' => 'Tus métodos principales de acceso están protegidos.', 'tone' => 'green', 'icon' => 'bi-shield-check'],
            2 => ['label' => 'Buena', 'description' => 'Puedes mejorar la protección activando otra medida.', 'tone' => 'blue', 'icon' => 'bi-shield'],
            default => ['label' => 'Reforzar', 'description' => 'Activa 2FA o una llave de acceso para mejorarla.', 'tone' => 'amber', 'icon' => 'bi-shield-exclamation'],
        };
    }

    #[Computed]
    public function connectedSessions(): Collection
    {
        $sessions = $this->canManageSessions
            ? DB::connection(config('session.connection'))
                ->table(config('session.table', 'sessions'))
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
                    'Safari' => 'bi-browser-safari',
                    default => 'bi-display',
                },
                'ip' => $session->ip_address ?? 'Sin registro',
                'date' => Carbon::createFromTimestamp($session->last_activity, 'America/Lima'),
                'current' => $session->id === Session::getId(),
            ];
        })->sortByDesc('current')->values();
    }

    #[Computed]
    public function securityActivity(): Collection
    {
        $activity = AuditLog::query()
            ->where('actor_user_id', Auth::id())
            ->where(function ($query): void {
                $query
                    ->whereIn('module', ['Seguridad', 'Security', 'Sistema'])
                    ->orWhereIn('action', ['password.updated', 'two_factor.enabled', 'two_factor.disabled', 'passkey.created', 'passkey.deleted', 'security.updated']);
            })
            ->latest('created_at')
            ->limit(6)
            ->get(['action', 'module', 'description', 'created_at'])
            ->map(fn (AuditLog $log): array => [
                'title' => $log->description ?: Str::headline($log->action),
                'description' => $log->module ?: 'Seguridad',
                'date' => $log->created_at,
                'icon' => $this->activityIcon($log->action),
            ]);

        if ($activity->isNotEmpty()) {
            return $activity;
        }

        return collect([
            [
                'title' => 'Estado de seguridad revisado',
                'description' => $this->securityStatus['label'].' · cuenta protegida',
                'date' => Auth::user()->updated_at,
                'icon' => 'bi-shield-check',
            ],
            [
                'title' => 'Cuenta creada',
                'description' => 'Registro inicial de acceso',
                'date' => Auth::user()->created_at,
                'icon' => 'bi-person-check',
            ],
        ]);
    }

    #[Computed]
    public function securityRecommendations(): array
    {
        return [
            [
                'label' => '2FA '.($this->twoFactorEnabled ? 'activada' : 'pendiente'),
                'description' => $this->twoFactorEnabled ? 'Tu cuenta usa autenticacion en dos pasos.' : 'Protege el acceso con un codigo de tu autenticador.',
                'icon' => $this->twoFactorEnabled ? 'bi-check-circle-fill' : 'bi-exclamation-circle-fill',
                'tone' => $this->twoFactorEnabled ? 'green' : 'amber',
            ],
            [
                'label' => 'Llaves de acceso '.(count($this->passkeys) > 0 ? 'configuradas' : 'pendientes'),
                'description' => count($this->passkeys) > 0 ? 'Tienes '.count($this->passkeys).' llave(s) registrada(s).' : 'Puedes iniciar sesion sin depender de una contrasena.',
                'icon' => count($this->passkeys) > 0 ? 'bi-check-circle-fill' : 'bi-info-circle-fill',
                'tone' => count($this->passkeys) > 0 ? 'green' : 'blue',
            ],
            [
                'label' => Auth::user()->hasVerifiedEmail() ? 'Correo verificado' : 'Correo pendiente de verificación',
                'description' => Auth::user()->hasVerifiedEmail() ? 'El correo de tu cuenta está confirmado.' : 'Verifica tu correo para reforzar la recuperación.',
                'icon' => Auth::user()->hasVerifiedEmail() ? 'bi-check-circle-fill' : 'bi-exclamation-circle-fill',
                'tone' => Auth::user()->hasVerifiedEmail() ? 'green' : 'amber',
            ],
        ];
    }

    #[Computed]
    public function securityAlertOptions(): array
    {
        return [
            ['key' => 'email', 'label' => 'Correo electrónico', 'description' => 'Recibe alertas de nuevos inicios de sesión.', 'icon' => 'bi-envelope'],
            ['key' => 'push', 'label' => 'Notificaciones en la aplicación', 'description' => 'Recibe avisos en tiempo real en tu navegador.', 'icon' => 'bi-phone'],
            ['key' => 'location', 'label' => 'Alertar por nueva ubicación', 'description' => 'Te avisaremos cuando se detecte una ubicación nueva.', 'icon' => 'bi-geo-alt'],
        ];
    }

    public function activityIcon(string $action): string
    {
        return match (true) {
            Str::contains($action, 'password') => 'bi-key',
            Str::contains($action, 'two_factor') => 'bi-shield-check',
            Str::contains($action, 'passkey') => 'bi-fingerprint',
            default => 'bi-shield-lock',
        };
    }

    private function persistSecurityAlerts(): void
    {
        $preferences = Auth::user()->preferences ?? [];
        $preferences['security_alerts'] = $this->securityAlerts;

        Auth::user()->forceFill(['preferences' => $preferences])->save();
    }
};
