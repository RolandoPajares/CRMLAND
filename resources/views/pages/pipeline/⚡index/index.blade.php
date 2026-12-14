

<section class="crm-page crm-pipeline-page">
    <header class="crm-page-header crm-pipeline-page-header">
        <div>
            <p class="crm-eyebrow">Comercial</p>
            <h1 class="crm-module-title">Pipeline</h1>
            <p class="crm-module-description">Gestión visual y administrativa de oportunidades por etapa del proceso
                comercial.</p>
            <p class="crm-pipeline-scope"><i class="bi bi-shield-check" aria-hidden="true"></i>
                {{ $this->currentRoleLabel }} · Vista aislada por rol y equipo</p>
        </div>
        <div class="crm-actions crm-pipeline-header-actions">
            <flux:button icon="arrow-path" wire:click="$refresh" wire:loading.attr="disabled">Actualizar</flux:button>
            <x-report-format-dropdown method="exportPipeline" />
            @can('leads.create')
                <flux:button icon="plus" variant="primary" :href="route('leads.index', ['showForm' => 1])" wire:navigate>
                    Nuevo lead</flux:button>
            @endcan
        </div>
    </header>

    <section class="crm-pipeline-stats" aria-label="Resumen del pipeline">
        @foreach ($this->pipelineStats as $stat)
            <article class="crm-pipeline-stat" wire:key="pipeline-stat-{{ $stat['key'] }}">
                <span class="crm-pipeline-stat-icon is-{{ $stat['tone'] }}"><i class="bi {{ $stat['icon'] }}"
                        aria-hidden="true"></i></span>
                <span>{{ $stat['label'] }}</span>
                <strong>{{ $stat['value'] }}</strong>
                <small><i class="bi bi-arrow-up-right" aria-hidden="true"></i> {{ $stat['change'] }} <em>vs. mes
                        anterior</em></small>
            </article>
        @endforeach
    </section>

    <section class="crm-card crm-pipeline-funnel" aria-labelledby="pipeline-funnel-title">
        <div class="crm-pipeline-funnel-heading">
            <i class="bi bi-funnel-fill" aria-hidden="true"></i>
            <h2 id="pipeline-funnel-title">Embudo comercial de clientes</h2>
        </div>
        <div class="crm-pipeline-funnel-track" role="list" aria-label="Etapas del embudo comercial">
            @foreach ($this->funnelStages as $stage)
                <article class="crm-pipeline-funnel-stage is-{{ $stage['tone'] }}" role="listitem"
                    wire:key="pipeline-funnel-stage-{{ $stage['key'] }}">
                    <span class="crm-pipeline-funnel-stage__icon"><i class="bi {{ $stage['icon'] }}"
                            aria-hidden="true"></i></span>
                    <h3>{{ $stage['label'] }}</h3>
                    <strong class="crm-pipeline-funnel-stage__count"
                        aria-label="{{ number_format($stage['count']) }} leads">{{ number_format($stage['count']) }}</strong>
                </article>
                @if (! $loop->last)
                    <span class="crm-pipeline-funnel-arrow" aria-hidden="true"><i class="bi bi-chevron-right"></i></span>
                @endif
            @endforeach
        </div>
    </section>

    <section class="crm-card crm-pipeline-filters">
        <div class="crm-pipeline-filter-top">
            <flux:input wire:model.live.debounce.350ms="search" icon="magnifying-glass"
                placeholder="Buscar lead por nombre, teléfono o propiedad..." />
            <div class="crm-actions">
                <flux:button size="sm" icon="magnifying-glass" variant="primary" wire:click="$refresh">Buscar
                </flux:button>
                <flux:button size="sm" variant="ghost" icon="arrow-path" wire:click="resetFilters">Limpiar filtros
                </flux:button>
            </div>
        </div>
        <div class="crm-pipeline-filter-grid">
            <flux:select wire:model.live="assignedUser" label="Asesor">
                <option value="">Todos</option>@foreach ($this->advisors as $advisor)
                    <option value="{{ $advisor->id }}" wire:key="pipeline-advisor-{{ $advisor->id }}">{{ $advisor->name }}
                </option>@endforeach
            </flux:select>
            <flux:select wire:model.live="source" label="Origen">
                <option value="">Todos</option>@foreach ($this->sources as $item)
                    <option value="{{ $item->id }}" wire:key="pipeline-source-{{ $item->id }}">{{ $item->name }}</option>
                @endforeach
            </flux:select>
            <div class="crm-pipeline-date-range">
                <flux:input wire:model.live="dateFrom" label="Desde" type="date" /><span>—</span>
                <flux:input wire:model.live="dateTo" label="Hasta" type="date" />
            </div>
            <div class="crm-pipeline-view-indicator"><span>Vista</span><strong><i class="bi bi-kanban"
                        aria-hidden="true"></i> Kanban</strong></div>
        </div>
    </section>

    <div class="crm-pipeline-board">
        @foreach ($this->statuses as $status)
        @php($stageLeads = $this->stageLeads($status->id))
        <section class="crm-pipeline-column" style="--stage-color: {{ $status->color ?: '#008cff' }}"
            wire:key="pipeline-stage-{{ $status->id }}">
            <header class="crm-pipeline-column-header">
                <div class="crm-pipeline-column-title"><span></span>
                    <div>
                        <h2>{{ $status->name }}</h2>
                        <p>{{ $stageLeads->count() }} lead(s) <b>·</b> {{ $this->stageTotal($status->id) }}</p>
                    </div>
                </div>
                @can('pipeline.edit')<button type="button" class="crm-pipeline-column-more" title="Opciones de etapa"
                    aria-label="Opciones de etapa"><i class="bi bi-three-dots-vertical"
                aria-hidden="true"></i></button>@endcan
            </header>
            <div class="crm-pipeline-column-body">
                @forelse ($stageLeads as $lead)
                @php($priority = $this->priorityFor($lead))
                <article class="crm-pipeline-card" wire:key="pipeline-lead-{{ $lead->id }}">
                    <div class="crm-pipeline-card-top">
                        <a href="{{ route('leads.show', $lead) }}" wire:navigate class="crm-pipeline-person">
                            <span
                                class="crm-pipeline-avatar is-{{ $this->avatarTone($lead->id) }}">{{ Str::initials($lead->full_name, true) }}</span>
                            <span><strong>{{ $lead->full_name }}</strong><small>{{ $lead->phone }}</small></span>
                        </a>
                        <span class="crm-pipeline-priority {{ $priority['class'] }}">{{ $priority['label'] }}</span>
                    </div>
                    <p class="crm-pipeline-location"><i class="bi bi-geo-alt"
                            aria-hidden="true"></i>{{ $lead->property_type ?: 'Interés inmobiliario' }} ·
                        {{ $lead->district ?: 'Sin distrito' }}</p>
                    <strong class="crm-pipeline-budget">{{ $lead->budgetDisplay() }}</strong>
                    <div class="crm-pipeline-card-meta"><span><i class="bi bi-circle-fill" aria-hidden="true"></i>
                            {{ $lead->source?->name ?? 'Sin origen' }}</span><time><i class="bi bi-calendar3"
                                aria-hidden="true"></i> {{ $this->followUpLabel($lead->next_follow_up_at) }}</time>
                    </div>
                    <footer class="crm-pipeline-card-footer">
                        <span class="crm-pipeline-assignee"><i class="bi bi-person-circle"
                                aria-hidden="true"></i>{{ $lead->assignedUser?->name ?? 'Sin asesor' }}</span>
                        <div class="crm-pipeline-card-actions">
                            @if ($lead->phone)<a href="tel:{{ $lead->phone }}" title="Llamar"
                                aria-label="Llamar a {{ $lead->full_name }}"><i class="bi bi-telephone"
                            aria-hidden="true"></i></a>@endif
                            @if ($lead->email)<a href="mailto:{{ $lead->email }}" title="Enviar correo"
                                aria-label="Enviar correo a {{ $lead->full_name }}"><i class="bi bi-envelope"
                            aria-hidden="true"></i></a>@endif
                            @can('update', $lead)
                                @can('pipeline.edit')
                                    <details class="crm-pipeline-move-menu">
                                        <summary title="Mover de etapa" aria-label="Mover {{ $lead->full_name }} de etapa"><i
                                                class="bi bi-three-dots" aria-hidden="true"></i></summary>
                                        <div>
                                            <strong>Mover a</strong>
                                            @foreach ($this->statuses as $target)
                                                @if ($target->id !== $status->id)
                                                    <button type="button" wire:click="moveLead({{ $lead->id }}, {{ $target->id }})"
                                                        wire:key="move-{{ $lead->id }}-{{ $target->id }}">{{ $target->name }}</button>
                                                @endif
                                            @endforeach
                                        </div>
                                    </details>
                                @endcan
                            @endcan
                        </div>
                    </footer>
                </article>
                @empty
                <div class="crm-pipeline-empty"><i class="bi bi-inbox" aria-hidden="true"></i><span>Sin leads en esta
                        etapa</span></div>
                @endforelse
            </div>
        </section>
        @endforeach
    </div>

    <div class="crm-pipeline-bottom-grid">
        <section class="crm-card crm-pipeline-list-card">
            <div class="crm-pipeline-card-heading">
                <div>
                    <h2><i class="bi bi-clock-history" aria-hidden="true"></i> Actividad reciente</h2>
                    <p>Últimos movimientos registrados en el pipeline.</p>
                </div>
                <flux:button size="sm" variant="ghost" :href="route('follow-ups.index')" wire:navigate>Ver todas <i
                        class="bi bi-arrow-right" aria-hidden="true"></i></flux:button>
            </div>
            <div class="crm-pipeline-activity-list">
                @forelse ($this->recentActivities as $activity)
                    <article class="crm-pipeline-activity" wire:key="pipeline-activity-{{ $activity->id }}"><span
                            class="crm-pipeline-activity-icon is-{{ $this->avatarTone($activity->id) }}"><i
                                class="bi {{ $this->activityIcon($activity->type) }}" aria-hidden="true"></i></span>
                        <div>
                            <strong>{{ $activity->user?->name ?? 'Sistema' }}</strong><span>{{ $activity->title }}</span><small>{{ $activity->lead?->full_name }}
                                · {{ $activity->created_at?->diffForHumans() }}</small></div>
                    </article>
                @empty
                    <div class="crm-pipeline-mini-empty">No hay actividad reciente para mostrar.</div>
                @endforelse
            </div>
        </section>
        <section class="crm-card crm-pipeline-list-card">
            <div class="crm-pipeline-card-heading">
                <div>
                    <h2><i class="bi bi-bell" aria-hidden="true"></i> Alertas del pipeline</h2>
                    <p>Prioridades que requieren seguimiento.</p>
                </div>
                <flux:button size="sm" variant="ghost" :href="route('follow-ups.index')" wire:navigate>Ver todas <i
                        class="bi bi-arrow-right" aria-hidden="true"></i></flux:button>
            </div>
            <div class="crm-pipeline-alert-list">
                @foreach ($this->alerts as $alert)
                    <article class="crm-pipeline-alert" wire:key="pipeline-alert-{{ $alert['label'] }}"><span
                            class="crm-pipeline-alert-icon is-{{ $alert['tone'] }}"><i class="bi {{ $alert['icon'] }}"
                                aria-hidden="true"></i></span>
                        <div><strong>{{ number_format($alert['value']) }}
                                {{ $alert['label'] }}</strong><small>{{ $alert['description'] }}</small></div><span
                            class="crm-pipeline-alert-count is-{{ $alert['tone'] }}">{{ number_format($alert['value']) }}</span>
                    </article>
                @endforeach
            </div>
        </section>
    </div>
</section>
