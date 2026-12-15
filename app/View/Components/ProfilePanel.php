<?php

namespace App\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

final class ProfilePanel extends Component
{
    public function __construct(public string $title, public string $description, public string $icon) {}

    public function render(): View
    {
        return view('components.profile-panel');
    }
}
