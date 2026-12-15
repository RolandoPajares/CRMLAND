<?php

namespace App\View\Components;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\Component;

final class DesktopUserMenu extends Component
{
    public ?string $avatarUrl;

    public function __construct(
        /** @var array<int, array<string, mixed>> */
        public array $accountItems = [],
        public ?User $user = null,
    ) {
        $this->user ??= Auth::user();
        $this->avatarUrl = $this->user?->avatar
            ? Storage::disk('public')->url($this->user->avatar)
            : null;
    }

    public function render(): View
    {
        return view('components.desktop-user-menu');
    }
}
