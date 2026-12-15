<?php

namespace App\View\Composers;

use App\Support\Navigation\CrmNavigation;
use Illuminate\View\View;

final class AppSidebarComposer
{
    public function __construct(private CrmNavigation $navigation) {}

    public function compose(View $view): void
    {
        if (! str_ends_with($view->name(), 'app.sidebar') || ! auth()->check()) {
            return;
        }

        $user = auth()->user();

        /** @var array<string, array<string, mixed>> $sourceGroups */
        $sourceGroups = $this->navigation->groupsFor($user);
        $groups = [];

        foreach ($sourceGroups as $heading => $group) {
            /** @var array<int, array<string, mixed>> $sections */
            $sections = $group['children'];
            $items = collect($sections)
                ->flatMap(fn (array $section): array => $section['items'])
                ->map(fn (array $item): array => [
                    ...$item,
                    'is_active' => request()->routeIs($item['active']),
                ])
                ->values();

            $groups[$heading] = [
                'icon' => $group['icon'] ?? 'bi-grid',
                'items' => $items->all(),
                'is_active' => $items->contains('is_active', true),
            ];
        }

        $view->with([
            'navGroups' => $groups,
            'accountItems' => $this->navigation->accountItemsFor($user),
            'currentUser' => $user,
            'searchRoute' => request()->routeIs('properties.*') ? 'properties.index' : 'leads.index',
            'currentPage' => $this->currentPage(),
            'notificationsAvailable' => collect($this->navigation->accountItemsFor($user))
                ->contains('route_name', 'notifications.index'),
        ]);
    }

    private function currentPage(): string
    {
        return collect([
            'profile.edit' => 'Mi perfil',
            'security.edit' => 'Seguridad',
            'appearance.edit' => 'Preferencias',
            'dashboard' => 'Panel',
            'leads.*' => 'Leads',
            'properties.*' => 'Propiedades',
            'notifications.*' => 'Notificaciones',
            'pipeline.*' => 'Pipeline',
            'follow-ups.*' => 'Seguimientos',
            'calendar.*' => 'Calendario',
            'reservations.*' => 'Reservas',
            'sales.*' => 'Ventas',
            'commissions.*' => 'Comisiones',
            'reports.*' => 'Reportes',
            'users.*' => 'Usuarios',
            'roles.*' => 'Roles',
            'permissions.*' => 'Permisos',
            'assistant' => 'Asistente IA',
        ])->first(fn (string $label, string $pattern): bool => request()->routeIs($pattern)) ?? 'Panel';
    }
}
