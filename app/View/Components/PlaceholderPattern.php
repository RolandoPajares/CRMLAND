<?php

namespace App\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Illuminate\View\Component;

final class PlaceholderPattern extends Component
{
    public function __construct(public string $id = '')
    {
        $this->id = $id !== '' ? $id : (string) Str::uuid();
    }

    public function render(): View
    {
        return view('components.placeholder-pattern');
    }
}
