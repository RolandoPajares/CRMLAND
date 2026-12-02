<section class="crm-page crm-assistant-page">
    <header class="crm-card crm-assistant-heading">
        <div class="crm-assistant-heading__title">
            <span class="crm-assistant-heading__icon"><i class="bi bi-stars" aria-hidden="true"></i></span>
            <div>
                <h1 class="crm-module-title">Asistente IA</h1>
                <p class="crm-module-description">{{ $this->roleContext['description'] }}</p>
            </div>
        </div>
        <div class="crm-assistant-heading__scope">
            <span class="crm-assistant-role-pill"><i class="bi {{ $this->roleContext['icon'] }}" aria-hidden="true"></i> Rol activo: <strong>{{ $this->roleContext['name'] }}</strong></span>
            <p>{{ $this->roleContext['scope'] }}</p>
        </div>
    </header>

    <div class="crm-assistant-metrics">
        @foreach ($this->metrics as $metric)
            <a class="crm-card crm-assistant-metric is-{{ $metric['tone'] }}" href="{{ $metric['href'] }}" wire:navigate wire:key="assistant-metric-{{ $metric['label'] }}">
                <span class="crm-assistant-metric__icon"><i class="bi {{ $metric['icon'] }}" aria-hidden="true"></i></span>
                <span class="crm-assistant-metric__copy"><small>{{ $metric['label'] }}</small><strong>{{ $metric['value'] }}</strong></span>
                <span class="crm-assistant-metric__meta"><em>{{ $metric['trend'] }}</em><b>{{ $metric['link'] }} <i class="bi bi-arrow-right"></i></b></span>
            </a>
        @endforeach
    </div>

    <div class="crm-assistant-layout">
        <div class="crm-assistant-main-column">
            <section class="crm-card crm-assistant-chat-card">
                <div class="crm-assistant-panel-heading">
                    <h2>Chat con tu asistente IA</h2>
                    <div class="crm-assistant-panel-actions">
                        <button type="button" wire:click="clearConversation" title="Reiniciar conversación" aria-label="Reiniciar conversación"><i class="bi bi-clock-history"></i></button>
                        <button type="button" wire:click="clearConversation" title="Limpiar chat" aria-label="Limpiar chat"><i class="bi bi-trash3"></i></button>
                        <button type="button" title="Expandir chat" aria-label="Expandir chat"><i class="bi bi-arrows-angle-expand"></i></button>
                    </div>
                </div>

                <div class="crm-assistant-conversation" aria-live="polite">
                    @foreach ($conversation as $entry)
                        <div class="crm-assistant-message is-{{ $entry['type'] }}" wire:key="assistant-message-{{ $loop->index }}">
                            <span class="crm-assistant-message__avatar"><i class="bi {{ $entry['type'] === 'assistant' ? 'bi-robot' : 'bi-person-fill' }}" aria-hidden="true"></i></span>
                            <div class="crm-assistant-message__body">
                                @if ($entry['type'] === 'assistant')
                                    <strong>{{ $this->roleContext['name'] === 'Administrador' ? 'Asistente IA' : 'Asistente IA · '.$this->roleContext['name'] }}</strong>
                                @endif
                                <p>{{ $entry['text'] }}</p>
                                <small>{{ $entry['time'] }}</small>
                            </div>
                        </div>
                    @endforeach
                </div>

                @if ($showSuggestions)
                    <div class="crm-assistant-suggestions">
                        <h3>Sugerencias rápidas</h3>
                        <div class="crm-assistant-suggestion-grid">
                            @foreach ($this->suggestions as $suggestion)
                                <button type="button" wire:click="askSuggestion('{{ addslashes($suggestion['label']) }}')" wire:key="assistant-suggestion-{{ $loop->index }}">
                                    <span class="is-{{ $suggestion['tone'] }}"><i class="bi {{ $suggestion['icon'] }}" aria-hidden="true"></i></span>
                                    <span>{{ $suggestion['label'] }}</span>
                                    <i class="bi bi-chevron-right" aria-hidden="true"></i>
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endif

                <form class="crm-assistant-composer" wire:submit="sendMessage">
                    <input type="text" wire:model.live="message" placeholder="Escribe tu mensaje aquí..." aria-label="Mensaje para el asistente IA">
                    <button type="submit" aria-label="Enviar mensaje"><i class="bi bi-send-fill"></i></button>
                </form>
                <p class="crm-assistant-disclaimer"><i class="bi bi-info-circle-fill" aria-hidden="true"></i> El asistente puede usar la información global del CRM para darte respuestas más precisas y realizar acciones según tus permisos.</p>
            </section>

            <section class="crm-card crm-assistant-recommendations">
                <div class="crm-assistant-panel-heading">
                    <h2><i class="bi bi-lightbulb-fill" aria-hidden="true"></i> Recomendaciones del día</h2>
                    <span><i class="bi bi-stars" aria-hidden="true"></i> Generadas por IA</span>
                </div>
                <div class="crm-assistant-recommendation-grid">
                    @foreach ($this->recommendations as $recommendation)
                        <article class="crm-assistant-recommendation is-{{ $recommendation['tone'] }}" wire:key="assistant-recommendation-{{ $loop->index }}">
                            <span><i class="bi {{ $recommendation['icon'] }}" aria-hidden="true"></i></span>
                            <div><strong>{{ $recommendation['title'] }}</strong><p>{{ $recommendation['description'] }}</p></div>
                            <i class="bi bi-chevron-right" aria-hidden="true"></i>
                        </article>
                    @endforeach
                </div>
            </section>
        </div>

        <aside class="crm-assistant-side-column">
            <section class="crm-card crm-assistant-actions-card">
                <div class="crm-assistant-panel-heading"><h2>Acciones rápidas</h2><a href="{{ route('dashboard') }}" wire:navigate>Ver todas <i class="bi bi-arrow-right"></i></a></div>
                <div class="crm-assistant-action-grid">
                    @foreach ($this->quickActions as $action)
                        <a class="crm-assistant-action is-{{ $action['tone'] }}" href="{{ $action['href'] }}" wire:navigate wire:key="assistant-action-{{ $loop->index }}">
                            <i class="bi {{ $action['icon'] }}" aria-hidden="true"></i><span>{{ $action['label'] }}</span>
                        </a>
                    @endforeach
                </div>
            </section>

            <section class="crm-card crm-assistant-permissions-card">
                <div class="crm-assistant-permissions-icon"><i class="bi bi-lock-fill" aria-hidden="true"></i></div>
                <div class="crm-assistant-panel-heading"><h2>Permisos del asistente</h2><span><i class="bi bi-check-circle-fill"></i> {{ $this->roleContext['permission_status'] }}</span></div>
                <p>{{ $this->roleContext['permission_copy'] }}</p>
            </section>

            <section class="crm-card crm-assistant-history-card">
                <div class="crm-assistant-panel-heading"><h2>Historial reciente</h2><button type="button" wire:click="clearConversation">Ver todo <i class="bi bi-arrow-right"></i></button></div>
                <div class="crm-assistant-history-list">
                    @foreach ($this->recentHistory as $item)
                        <div class="crm-assistant-history-row" wire:key="assistant-history-{{ $loop->index }}">
                            <span class="is-{{ $item['tone'] }}"><i class="bi {{ $item['icon'] }}" aria-hidden="true"></i></span><strong>{{ $item['label'] }}</strong><time>{{ $item['time'] }}</time><i class="bi bi-three-dots"></i>
                        </div>
                    @endforeach
                </div>
            </section>
        </aside>
    </div>
</section>