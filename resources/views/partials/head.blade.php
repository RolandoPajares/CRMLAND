<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />

<title>{{ filled($title ?? null) ? $title.' - '.config('app.name', 'Laravel') : config('app.name', 'Laravel') }}</title>

<link rel="icon" href="{{ asset('assets/img/crmland-logo.webp') }}" type="image/webp">
<link rel="apple-touch-icon" href="{{ asset('assets/img/crmland-logo.webp') }}">

@fonts
@php
    $moduleStylesheet = match (request()->route()?->getName()) {
        'assistant' => 'resources/css/modules/asistente.css',
        'calendar.index' => 'resources/css/modules/calendario.css',
        'commissions.index' => 'resources/css/modules/comisiones.css',
        'follow-ups.index' => 'resources/css/modules/seguimientos.css',
        'leads.index', 'leads.show' => 'resources/css/modules/leads.css',
        'notifications.index' => 'resources/css/modules/notificaciones.css',
        'permissions.index' => 'resources/css/modules/permisos.css',
        'pipeline.index' => 'resources/css/modules/pipeline.css',
        'profile.edit' => 'resources/css/modules/perfil.css',
        'properties.index', 'properties.show' => 'resources/css/modules/propiedades.css',
        'reports.index' => 'resources/css/modules/reportes.css',
        'reservations.index' => 'resources/css/modules/reservas.css',
        'roles.index' => 'resources/css/modules/roles.css',
        'security.edit' => 'resources/css/modules/seguridad.css',
        'sales.index' => 'resources/css/modules/ventas.css',
        'users.index' => 'resources/css/modules/usuarios.css',
        'appearance.edit' => 'resources/css/modules/preferencias.css',
        'dashboard' => 'resources/css/modules/panel.css',
        default => null,
    };
    $viteEntries = ['resources/css/app.css'];

    if ($moduleStylesheet !== null) {
        $viteEntries[] = $moduleStylesheet;
    }
@endphp
@vite($viteEntries)
@fluxAppearance
