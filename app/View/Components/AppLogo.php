<?php

namespace App\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

final class AppLogo extends Component
{
    public function __construct(public bool $sidebar = false) {}

    public function render(): View
    {
        return view('components.app-logo');
    }
}
