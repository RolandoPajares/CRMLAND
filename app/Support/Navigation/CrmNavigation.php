<?php

namespace App\Support\Navigation;

use App\Models\NavigationItem;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;

final class CrmNavigation
{
    /** @return array<string, mixed> */
    public function groupsFor(User $user): array
    {
        return $this->buildGroups($user, 'main') + $this->buildGroups($user, 'account');
    }

    /** @return array<int, mixed> */
    public function accountItemsFor(User $user): array
    {
        $groups = $this->buildGroups($user, 'account');
        $account = reset($groups);

        if (! is_array($account) || ! is_array($account['children'] ?? null)) {
            return [];
        }

        return collect($account['children'])
            ->filter(fn (mixed $section): bool => is_array($section) && is_array($section['items'] ?? null))
            ->flatMap(fn (array $section): array => $section['items'])
            ->values()
            ->all();
    }

    /** @return array<string, mixed> */
    private function buildGroups(User $user, string $area): array
    {
        return NavigationItem::query()
            ->where('area', $area)
            ->where('type', 'group')
            ->where('is_active', true)
            ->with(['children.children'])
            ->orderBy('sort_order')
            ->get()
            ->mapWithKeys(function (NavigationItem $group) use ($user): array {
                $children = $group->children->sortBy('sort_order')->map(function (NavigationItem $section) use ($user): ?array {
                    $items = $section->children->sortBy('sort_order')
                        ->filter(fn (NavigationItem $item): bool => $this->isVisible($item, $user))
                        ->map(fn (NavigationItem $item): array => [
                            'label' => $item->label,
                            'icon' => $item->icon,
                            'route_name' => $item->route_name,
                            'href' => route($item->route_name),
                            'active' => $item->active_pattern ?: $item->route_name,
                        ])->values()->all();

                    return $items === [] ? null : [
                        'label' => $section->label,
                        'icon' => $section->icon,
                        'items' => $items,
                    ];
                })->filter()->values()->all();

                return $children === [] ? [] : [$group->label => [
                    'icon' => $group->icon,
                    'children' => $children,
                ]];
            })->all();
    }

    private function isVisible(NavigationItem $item, User $user): bool
    {
        return filled($item->route_name)
            && Route::has($item->route_name)
            && ($item->permission === null || Gate::forUser($user)->allows($item->permission));
    }
}
