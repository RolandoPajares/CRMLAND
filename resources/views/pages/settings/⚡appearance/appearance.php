<?php

use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Preferencias')] class extends Component
{
    public string $theme = 'light';

    public string $language = 'es-PE';

    public string $timezone = 'America/Lima';

    public string $dateFormat = 'DD/MM/YYYY';

    public string $timeFormat = '24h';

    public string $currency = 'PEN';

    public string $homePage = 'dashboard';

    public string $leadView = 'table';

    public string $tableDensity = 'standard';

    public string $interfaceSize = 'standard';

    public bool $showMetrics = true;

    public bool $reduceAnimations = false;

    public bool $highContrast = false;

    public bool $confirmSensitiveActions = true;

    public array $notificationPreferences = [
        'email' => true,
        'push' => true,
        'followups' => true,
        'reservations' => true,
        'daily_summary' => false,
    ];

    public function mount(): void
    {
        $this->loadPreferences();
    }

    public function setTheme(string $theme): void
    {
        if (in_array($theme, ['light', 'dark', 'system'], true)) {
            $this->theme = $theme;
        }
    }

    public function toggleNotification(string $key): void
    {
        if (array_key_exists($key, $this->notificationPreferences)) {
            $this->notificationPreferences[$key] = ! $this->notificationPreferences[$key];
        }
    }

    public function resetPreferences(): void
    {
        $this->theme = 'light';
        $this->language = 'es-PE';
        $this->timezone = 'America/Lima';
        $this->dateFormat = 'DD/MM/YYYY';
        $this->timeFormat = '24h';
        $this->currency = 'PEN';
        $this->homePage = 'dashboard';
        $this->leadView = 'table';
        $this->tableDensity = 'standard';
        $this->interfaceSize = 'standard';
        $this->showMetrics = true;
        $this->reduceAnimations = false;
        $this->highContrast = false;
        $this->confirmSensitiveActions = true;
        $this->notificationPreferences = [
            'email' => true,
            'push' => true,
            'followups' => true,
            'reservations' => true,
            'daily_summary' => false,
        ];

        Flux::toast(variant: 'success', text: 'Valores predeterminados restaurados. Guarda los cambios para aplicarlos.');
    }

    public function save(): void
    {
        $validated = $this->validate([
            'theme' => ['required', 'in:light,dark,system'],
            'language' => ['required', 'in:es-PE,es-ES,en-US'],
            'timezone' => ['required', 'in:America/Lima,America/Bogota,Europe/Madrid,UTC'],
            'dateFormat' => ['required', 'in:DD/MM/YYYY,MM/DD/YYYY,YYYY-MM-DD'],
            'timeFormat' => ['required', 'in:12h,24h'],
            'currency' => ['required', 'in:PEN,USD,EUR'],
            'homePage' => ['required', 'in:dashboard,leads,pipeline,calendar,reports'],
            'leadView' => ['required', 'in:table,kanban'],
            'tableDensity' => ['required', 'in:compact,standard,comfortable'],
            'interfaceSize' => ['required', 'in:small,standard,large'],
            'showMetrics' => ['boolean'],
            'reduceAnimations' => ['boolean'],
            'highContrast' => ['boolean'],
            'confirmSensitiveActions' => ['boolean'],
            'notificationPreferences' => ['array'],
            'notificationPreferences.*' => ['boolean'],
        ]);

        $user = Auth::user();
        $user->forceFill([
            'preferences' => [
                'theme' => $validated['theme'],
                'language' => $validated['language'],
                'timezone' => $validated['timezone'],
                'date_format' => $validated['dateFormat'],
                'time_format' => $validated['timeFormat'],
                'currency' => $validated['currency'],
                'home_page' => $validated['homePage'],
                'lead_view' => $validated['leadView'],
                'table_density' => $validated['tableDensity'],
                'interface_size' => $validated['interfaceSize'],
                'show_metrics' => $validated['showMetrics'],
                'reduce_animations' => $validated['reduceAnimations'],
                'high_contrast' => $validated['highContrast'],
                'confirm_sensitive_actions' => $validated['confirmSensitiveActions'],
                'notifications' => $validated['notificationPreferences'],
            ],
        ])->save();

        Flux::toast(variant: 'success', text: 'Preferencias guardadas correctamente.');
    }

    #[Computed]
    public function roleInfo(): array
    {
        $user = Auth::user();
        $user->loadMissing('role.permissions');

        return match (true) {
            $user->isAdministrador() => ['name' => 'Administrador', 'description' => 'Control total del CRM y configuración global disponible.', 'icon' => 'bi-shield-check', 'tone' => 'blue'],
            $user->isSupervisor() => ['name' => 'Supervisor', 'description' => 'Gestiona la actividad y el rendimiento de su equipo.', 'icon' => 'bi-people', 'tone' => 'purple'],
            default => ['name' => 'Asesor', 'description' => 'Gestiona leads, clientes y oportunidades asignadas.', 'icon' => 'bi-person', 'tone' => 'green'],
        };
    }

    #[Computed]
    public function homePageOptions(): array
    {
        $user = Auth::user();
        $options = [['value' => 'dashboard', 'label' => $user->isAsesor() ? 'Mi panel comercial' : ($user->isSupervisor() ? 'Panel de equipo' : 'Panel principal'), 'icon' => 'bi-house']];

        if ($user->hasPermission('leads.view')) {
            $options[] = ['value' => 'leads', 'label' => $user->isAsesor() ? 'Mis leads' : 'Leads', 'icon' => 'bi-people'];
        }

        if ($user->hasPermission('pipeline.view')) {
            $options[] = ['value' => 'pipeline', 'label' => 'Pipeline', 'icon' => 'bi-kanban'];
        }

        if ($user->hasPermission('appointments.view')) {
            $options[] = ['value' => 'calendar', 'label' => 'Calendario', 'icon' => 'bi-calendar3'];
        }

        if ($user->hasPermission('reports.view')) {
            $options[] = ['value' => 'reports', 'label' => $user->isAsesor() ? 'Mis reportes' : 'Reportes', 'icon' => 'bi-bar-chart'];
        }

        return $options;
    }

    #[Computed]
    public function accessibleModules(): array
    {
        $user = Auth::user();

        return collect([
            ['permission' => 'dashboard.view', 'label' => 'Panel', 'icon' => 'bi-speedometer2'],
            ['permission' => 'leads.view', 'label' => $user->isAsesor() ? 'Mis leads' : 'Leads', 'icon' => 'bi-people'],
            ['permission' => 'pipeline.view', 'label' => 'Pipeline', 'icon' => 'bi-kanban'],
            ['permission' => 'properties.view', 'label' => 'Propiedades', 'icon' => 'bi-buildings'],
            ['permission' => 'followups.view', 'label' => 'Seguimientos', 'icon' => 'bi-clipboard-check'],
            ['permission' => 'appointments.view', 'label' => 'Calendario', 'icon' => 'bi-calendar3'],
            ['permission' => 'sales.view', 'label' => 'Ventas', 'icon' => 'bi-cash-stack'],
            ['permission' => 'reports.view', 'label' => $user->isAsesor() ? 'Mis reportes' : 'Reportes', 'icon' => 'bi-bar-chart'],
            ['permission' => 'users.view', 'label' => 'Usuarios', 'icon' => 'bi-person-gear'],
            ['permission' => 'settings.edit', 'label' => 'Configuración global', 'icon' => 'bi-gear'],
        ])->filter(fn (array $module): bool => $user->hasPermission($module['permission']))->values()->all();
    }

    public function preferenceValue(string $key, mixed $default = null): mixed
    {
        return Auth::user()->preferences[$key] ?? $default;
    }

    private function loadPreferences(): void
    {
        $preferences = Auth::user()->preferences ?? [];
        $notifications = $preferences['notifications'] ?? [];

        $this->theme = $preferences['theme'] ?? 'light';
        $this->language = $preferences['language'] ?? 'es-PE';
        $this->timezone = $preferences['timezone'] ?? 'America/Lima';
        $this->dateFormat = $preferences['date_format'] ?? 'DD/MM/YYYY';
        $this->timeFormat = $preferences['time_format'] ?? '24h';
        $this->currency = $preferences['currency'] ?? 'PEN';
        $this->homePage = $preferences['home_page'] ?? 'dashboard';
        $this->leadView = $preferences['lead_view'] ?? 'table';
        $this->tableDensity = $preferences['table_density'] ?? 'standard';
        $this->interfaceSize = $preferences['interface_size'] ?? 'standard';
        $this->showMetrics = (bool) ($preferences['show_metrics'] ?? true);
        $this->reduceAnimations = (bool) ($preferences['reduce_animations'] ?? false);
        $this->highContrast = (bool) ($preferences['high_contrast'] ?? false);
        $this->confirmSensitiveActions = (bool) ($preferences['confirm_sensitive_actions'] ?? true);
        $this->notificationPreferences = array_merge($this->notificationPreferences, $notifications);
    }
};
