<?php

namespace App\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

final class AuthSessionStatus extends Component
{
    public function __construct(public ?string $status = null) {}

    public function render(): View
    {
        return view('components.auth-session-status');
    }
}
