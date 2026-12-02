<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="crm-body min-h-screen">
        <header class="crm-shell-header">
            <a class="crm-shell-brand" href="{{ route('dashboard') }}" wire:navigate aria-label="CRMLAND, ir al panel">
                <span class="crm-shell-brand-mark" aria-hidden="true">
                    <img src="{{ asset('assets/img/crmland-logo.webp') }}" alt="">
                </span>
                <span class="crm-shell-brand-copy">
                    <strong>CRM<span>LAND</span></strong>
                    <small>CRM Inmobiliario</small>
                </span>
            </a>

            <div class="crm-shell-header-content">
                <div class="crm-shell-toolbar">
                    <flux:sidebar.toggle
                        class="crm-mobile-sidebar-toggle"
                        icon="bars-2"
                        aria-label="Abrir navegación"
                    />

                    <form class="crm-global-search" action="{{ route($searchRoute) }}" method="GET" role="search">
                        <i class="bi bi-search" aria-hidden="true"></i>
                        <input type="search" name="search" value="{{ request('search') }}" placeholder="Buscar propiedades, leads, clientes..." aria-label="Buscar {{ $searchRoute === 'properties.index' ? 'propiedades' : 'leads' }}">
                    </form>

                    <div class="crm-shell-actions">
                        <a class="crm-header-ai {{ request()->routeIs('assistant') ? 'is-active' : '' }}" href="{{ route('assistant') }}" aria-label="Abrir Asistente IA" wire:navigate>
                            <i class="bi bi-stars" aria-hidden="true"></i>
                            <span>Asistente IA</span>
                        </a>

                        @if ($notificationsAvailable)
                            <a class="crm-header-icon-link" href="{{ route('notifications.index') }}" title="Notificaciones" aria-label="Notificaciones" wire:navigate>
                                <i class="bi bi-bell" aria-hidden="true"></i>
                            </a>
                        @else
                            <span class="crm-header-icon-link is-disabled" role="img" aria-label="Notificaciones, no disponibles para este rol" title="Notificaciones no disponibles para este rol">
                                <i class="bi bi-bell" aria-hidden="true"></i>
                            </span>
                        @endif

                        <a class="crm-header-icon-link crm-header-help" href="{{ route('profile.edit') }}" title="Ayuda y perfil" aria-label="Ayuda y perfil" wire:navigate>
                            <i class="bi bi-question-circle" aria-hidden="true"></i>
                        </a>

                        <x-desktop-user-menu :account-items="$accountItems" :user="$currentUser" />
                    </div>
                </div>
            </div>
        </header>

        <div class="crm-workspace">
            <flux:sidebar sticky collapsible="true" class="crm-sidebar">
                <flux:sidebar.collapse class="crm-sidebar-collapse" tooltip="Contraer o expandir menú" />
                <nav class="crm-sidebar-menu" aria-label="Navegación principal">
                    @foreach ($navGroups as $heading => $group)
                        <section class="crm-sidebar-main-group">
                            <details class="crm-sidebar-top-group" {{ $group['is_active'] || $loop->first ? 'open' : '' }}>
                                <summary>
                                    <i class="crm-sidebar-top-group-icon bi {{ $group['icon'] ?? 'bi-grid' }}" aria-hidden="true"></i>
                                    <span>{{ $heading }}</span>
                                    <i class="crm-sidebar-top-group-chevron bi bi-chevron-down" aria-hidden="true"></i>
                                </summary>
                                <div class="crm-sidebar-top-group-content">
                                    @foreach ($group['items'] as $item)
                                        <a href="{{ $item['href'] }}" class="crm-sidebar-item {{ $item['is_active'] ? 'is-active' : '' }}" @if ($item['is_active']) aria-current="page" @endif wire:navigate>
                                            <span class="crm-nav-link">
                                                <i class="crm-nav-icon bi {{ $item['icon'] }}" aria-hidden="true"></i>
                                                <span>{{ $item['label'] }}</span>
                                            </span>
                                        </a>
                                    @endforeach
                                </div>
                            </details>
                        </section>
                    @endforeach
                </nav>

                <flux:spacer />
            </flux:sidebar>

            <div class="crm-workspace-content">
                <nav class="crm-shell-breadcrumb" aria-label="Ruta de navegación">
                    <i class="bi bi-house-door crm-breadcrumb-home" aria-hidden="true"></i>
                    <a href="{{ route('dashboard') }}" wire:navigate>Inicio</a>
                    <i class="bi bi-chevron-right" aria-hidden="true"></i>
                    <span aria-current="page">{{ $currentPage }}</span>
                </nav>

                {{ $slot }}
            </div>
        </div>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
