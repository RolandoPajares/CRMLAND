<section class="crm-security-page">
    <header class="crm-security-header">
        <div>
            <p class="crm-eyebrow">Mi cuenta</p>
            <h1>Seguridad</h1>
            <p>Protege tu cuenta, dispositivos y métodos de acceso en CRMLAND.</p>
        </div>
        <span class="crm-security-role-badge is-{{ $this->roleInfo['tone'] }}"><i class="bi {{ $this->roleInfo['icon'] }}"></i>{{ $this->roleInfo['name'] }}</span>
    </header>

    <nav class="crm-security-tabs" aria-label="Configuración de cuenta">
        <a href="{{ route('profile.edit') }}" wire:navigate><i class="bi bi-person"></i><span><strong>Perfil</strong><small>Información personal</small></span></a>
        <a href="{{ route('appearance.edit') }}" wire:navigate><i class="bi bi-sliders"></i><span><strong>Preferencias</strong><small>Apariencia y sistema</small></span></a>
        <a href="{{ route('security.edit') }}" class="is-active" wire:navigate><i class="bi bi-shield-check"></i><span><strong>Seguridad</strong><small>Contraseña y acceso</small></span></a>
    </nav>

    <section class="crm-security-metrics">
        <article class="crm-security-metric is-{{ $this->securityStatus['tone'] }}"><span><i class="bi {{ $this->securityStatus['icon'] }}"></i></span><div><small>Estado de seguridad</small><strong>{{ $this->securityStatus['label'] }}</strong></div><i class="bi bi-chevron-right"></i></article>
        <article class="crm-security-metric is-green"><span><i class="bi bi-lock"></i></span><div><small>2FA</small><strong>{{ $canManageTwoFactor && $twoFactorEnabled ? 'Activa' : 'Pendiente' }}</strong></div><i class="bi bi-chevron-right"></i></article>
        <article class="crm-security-metric is-blue"><span><i class="bi bi-display"></i></span><div><small>Sesiones activas</small><strong>{{ $this->connectedSessions->count() }}</strong></div><i class="bi bi-chevron-right"></i></article>
        <article class="crm-security-metric is-blue"><span><i class="bi bi-fingerprint"></i></span><div><small>Llaves de acceso</small><strong>{{ count($passkeys) }}</strong></div><i class="bi bi-chevron-right"></i></article>
    </section>

    <div class="crm-security-content">
        <main class="crm-security-main">
            <section class="crm-security-card">
                <div class="crm-security-section-heading"><span class="is-blue"><i class="bi bi-lock"></i></span><div><h2>Actualizar contrasena</h2><p>Usa una contrasena larga y segura para proteger tu cuenta.</p></div></div>
                <form method="POST" wire:submit="updatePassword" class="crm-security-password-form">
                    <flux:input wire:model="current_password" label="Contrasena actual" type="password" required autocomplete="current-password" viewable />
                    <flux:input wire:model="password" label="Nueva contrasena" type="password" required autocomplete="new-password" passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}" viewable />
                    <div class="crm-security-password-meter"><span></span><span></span><span></span><span></span><span></span><strong>Seguridad de la contrasena: Alta</strong></div>
                    <small class="crm-security-help">Mínimo 12 caracteres, mayúsculas, minúsculas, número y símbolo.</small>
                    <flux:input wire:model="password_confirmation" label="Confirmar contrasena" type="password" required autocomplete="new-password" passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}" viewable />
                    <div class="crm-security-form-actions"><flux:button variant="primary" type="submit" icon="lock-closed" data-test="update-password-button">Guardar cambios</flux:button></div>
                </form>
            </section>

            @if ($canManageTwoFactor)
                <section class="crm-security-card" wire:cloak>
                    <div class="crm-security-section-heading"><span class="is-green"><i class="bi bi-shield-lock"></i></span><div><h2>Autenticacion de dos factores</h2><p>Agrega una capa extra de seguridad al iniciar sesión.</p></div><span class="crm-security-inline-status {{ $twoFactorEnabled ? 'is-green' : 'is-amber' }}"><i class="bi bi-circle-fill"></i>{{ $twoFactorEnabled ? 'Activa' : 'Pendiente' }}</span></div>
                    @if ($twoFactorEnabled)
                        <div class="crm-security-method-card"><span><i class="bi bi-phone"></i></span><div><strong>Método actual: Aplicación autenticadora</strong><small>Recibe códigos de verificación desde tu app de autenticación.</small></div></div>
                        <div class="crm-security-button-row"><livewire:pages::settings.two-factor.recovery-codes :$requiresConfirmation /><flux:button variant="danger" wire:click="disable">Desactivar 2FA</flux:button></div>
                    @else
                        <div class="crm-security-info-box"><i class="bi bi-info-circle"></i><p>Al activar 2FA se solicitará un código seguro durante el inicio de sesión.</p></div>
                        <flux:modal.trigger name="two-factor-setup-modal"><flux:button variant="primary" wire:click="$dispatch('start-two-factor-setup')" icon="shield-check">Activar autenticacion de dos factores</flux:button></flux:modal.trigger>
                        <livewire:pages::settings.two-factor-setup-modal :requires-confirmation="$requiresConfirmation" />
                    @endif
                </section>
            @endif

            @if ($canManagePasskeys)
                <section class="crm-security-card" wire:cloak>
                    <div class="crm-security-section-heading"><span class="is-blue"><i class="bi bi-fingerprint"></i></span><div><h2>Llaves de acceso</h2><p>Inicia sesión sin contraseña usando dispositivos compatibles.</p></div><span class="crm-security-count-badge">{{ count($passkeys) }}</span></div>
                    <div class="crm-security-passkeys">
                        @forelse ($passkeys as $passkey)
                            <div class="crm-security-passkey" wire:key="security-passkey-{{ $passkey['id'] }}"><span class="crm-security-device-icon"><i class="bi bi-fingerprint"></i></span><span><strong>{{ $passkey['name'] }}</strong><small>{{ $passkey['authenticator'] ?: 'Dispositivo compatible' }} · Agregada {{ $passkey['created_at_diff'] }} @if ($passkey['last_used_at_diff']) · Último uso {{ $passkey['last_used_at_diff'] }}@endif</small></span><button type="button" wire:click="confirmDelete({{ $passkey['id'] }})" title="Eliminar llave"><i class="bi bi-trash3"></i></button></div>
                        @empty
                            <div class="crm-security-empty-passkeys"><span><i class="bi bi-fingerprint"></i></span><strong>Aun no tienes llaves de acceso</strong><small>Agrega una llave para iniciar sesión sin contraseña.</small></div>
                        @endforelse
                    </div>
                    <x-passkey-registration />
                </section>
            @endif
        </main>

        <aside class="crm-security-sidebar">
            <section class="crm-security-card">
                <div class="crm-security-side-heading"><span class="is-blue"><i class="bi bi-display"></i></span><h2>Sesiones activas</h2>@if ($this->connectedSessions->count() > 1)<button type="button" wire:click="$set('showSessionsModal', true)">Ver todas</button>@endif</div>
                <div class="crm-security-sessions">@foreach ($this->connectedSessions->take(4) as $session)<div class="crm-security-session" wire:key="security-session-{{ hash('sha256', $session['id']) }}"><span><i class="bi {{ $session['icon'] }}"></i></span><div><strong>{{ $session['platform'] }} · {{ $session['browser'] }}</strong><small><i class="bi bi-geo-alt"></i>{{ $session['ip'] }}</small></div><em class="{{ $session['current'] ? 'is-current' : '' }}">{{ $session['current'] ? 'Activa ahora' : $session['date']->locale('es')->isoFormat('DD MMM, HH:mm') }}</em><i class="bi bi-three-dots-vertical"></i></div>@endforeach</div>
                @if ($this->connectedSessions->count() > 1 && $canManageSessions)<button type="button" class="crm-security-danger-link" wire:click="$set('showSessionsModal', true)"><i class="bi bi-box-arrow-right"></i> Cerrar otras sesiones</button>@endif
            </section>

            <section class="crm-security-card">
                <div class="crm-security-side-heading"><span class="is-blue"><i class="bi bi-bell"></i></span><h2>Alertas de inicio de sesión</h2></div>
                <div class="crm-security-alert-list">@foreach ($this->securityAlertOptions as $option)<div><i class="bi {{ $option['icon'] }}"></i><span><strong>{{ $option['label'] }}</strong><small>{{ $option['description'] }}</small></span><button type="button" class="crm-security-switch {{ $securityAlerts[$option['key']] ? 'is-on' : '' }}" wire:click="toggleSecurityAlert('{{ $option['key'] }}')" aria-label="Cambiar {{ $option['label'] }}"><span></span></button></div>@endforeach</div>
            </section>

            <section class="crm-security-card">
                <div class="crm-security-side-heading"><span class="is-purple"><i class="bi bi-clock-history"></i></span><h2>Actividad de seguridad</h2><a href="{{ route('profile.edit') }}" wire:navigate>Ver historial</a></div>
                <div class="crm-security-activity">@foreach ($this->securityActivity as $activity)<div><span><i class="bi {{ $activity['icon'] }}"></i></span><span><strong>{{ $activity['title'] }}</strong><small>{{ $activity['description'] }}</small></span><time>{{ $activity['date']?->locale('es')->diffForHumans() }}</time></div>@endforeach</div>
            </section>

            <section class="crm-security-card">
                <div class="crm-security-side-heading"><span class="is-amber"><i class="bi bi-lightbulb"></i></span><h2>Recomendaciones</h2></div>
                <div class="crm-security-recommendations">@foreach ($this->securityRecommendations as $recommendation)<div><i class="bi {{ $recommendation['icon'] }} is-{{ $recommendation['tone'] }}"></i><span><strong>{{ $recommendation['label'] }}</strong><small>{{ $recommendation['description'] }}</small></span></div>@endforeach</div>
            </section>
        </aside>
    </div>

    <footer class="crm-security-footer"><span><i class="bi bi-shield-check"></i> Las medidas de seguridad se aplican a tu cuenta {{ $this->roleInfo['name'] }}.</span><a href="{{ route('dashboard') }}" wire:navigate>Volver al panel</a></footer>

    <flux:modal name="delete-passkey-modal" class="md:min-w-md crm-security-modal" @close="closeDeleteModal" wire:model="showDeleteModal">
        <div class="crm-security-modal-content"><div><flux:heading size="lg">Eliminar llave de acceso</flux:heading><flux:text>¿Deseas eliminar la llave de acceso "{{ $deletingPasskeyName }}"? Ya no podrás usarla para iniciar sesión.</flux:text></div><div class="crm-security-modal-actions"><flux:button variant="outline" wire:click="closeDeleteModal">Cancelar</flux:button><flux:button variant="danger" wire:click="deletePasskey">Eliminar llave de acceso</flux:button></div></div>
    </flux:modal>

    <flux:modal wire:model="showSessionsModal" class="crm-security-modal">
        <div class="crm-security-modal-content"><div><flux:heading size="lg">Cerrar otras sesiones</flux:heading><flux:text>Tu sesión actual se mantendrá abierta. Confirma tu contraseña para cerrar los demás dispositivos.</flux:text></div><form wire:submit="closeOtherSessions" class="crm-security-modal-form"><flux:input type="password" wire:model="sessionPassword" label="Contraseña actual" autocomplete="current-password" required />@error('sessionPassword')<flux:error name="sessionPassword" />@enderror<div class="crm-security-modal-actions"><flux:button type="button" variant="outline" wire:click="$set('showSessionsModal', false)">Cancelar</flux:button><flux:button type="submit" variant="primary" icon="arrow-right-start-on-rectangle">Cerrar otras sesiones</flux:button></div></form></div>
    </flux:modal>
</section>