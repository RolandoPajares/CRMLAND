<?php

namespace App\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

final class PasskeyVerify extends Component
{
    public string $optionsUrl;

    public string $submitUrl;

    public function __construct(
        string $optionsRoute = 'passkey.login-options',
        string $submitRoute = 'passkey.login',
        public string $label = 'Iniciar sesion con una llave de acceso',
        public string $loadingLabel = 'Autenticando...',
        public string $separator = 'O continuar con correo electronico',
    ) {
        $this->optionsUrl = route($optionsRoute);
        $this->submitUrl = route($submitRoute);
    }

    public function render(): View
    {
        return view('components.passkey-verify');
    }
}
