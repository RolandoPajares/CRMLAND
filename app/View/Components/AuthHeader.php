<?php

namespace App\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

final class AuthHeader extends Component
{
    public function __construct(public string $title, public string $description) {}

    public function render(): View
    {
        return view('components.auth-header');
    }
}
