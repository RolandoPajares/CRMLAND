<section class="crm-page crm-dashboard-page">
    <header class="crm-card crm-dashboard-hero">
        <div class="crm-dashboard-hero__copy">
            <p class="crm-eyebrow">Resumen general</p>
            <h1 class="crm-module-title">Panel principal</h1>
            <p class="crm-module-description">Actividad actual del equipo y oportunidades recientes.</p>
            <p class="crm-dashboard-hero__scope">{{ $this->activeRole['scope'] }} · Datos actualizados desde la base de
                datos</p>
        </div>
        <div class="crm-dashboard-hero__visual" aria-hidden="true">
            <img src="{{ asset('assets/img/profile-building.jpg') }}" alt="">
        </div>
    </header>

    <div class="crm-grid crm-grid--stats crm-dashboard-stats">
        @foreach ($this->dashboardStats as $stat)
            <article class="crm-card crm-dashboard-stat crm-dashboard-stat--{{ $stat['tone'] }}"
                wire:key="dashboard-stat-{{ $stat['key'] }}">
                <div class="crm-dashboard-stat__icon"><i class="bi {{ $stat['icon'] }}" aria-hidden="true"></i></div>
                <span>{{ $stat['label'] }}</span>
                <strong>{{ $stat['value'] }}</strong>
                <p class="crm-dashboard-stat__trend {{ $stat['trend']['positive'] ? 'is-positive' : 'is-negative' }}">
                    <i class="bi {{ $stat['trend']['positive'] ? 'bi-arrow-up-right' : 'bi-arrow-down-right' }}"
                        aria-hidden="true"></i>
                    {{ $stat['trend']['value'] }}
                    <small>vs. mes anterior</small>
                </p>
            </article>
        @endforeach
    </div>

    <div class="crm-dashboard-main-grid">
        <section class="crm-card crm-dashboard-chart-card">
            <div class="crm-dashboard-section-heading">
                <div>
                    <p class="crm-eyebrow">Evolución comercial</p>
                    <h2 class="crm-section-title">Actividad de los últimos 6 meses</h2>
                    <p class="crm-module-description">Leads, reservas y ventas registradas en tu alcance.</p>
                </div>
                <span class="crm-dashboard-filter-label">Últimos 6 meses</span>
            </div>
            @php($evolutionMax = max(1, (int) $this->commercialEvolution->flatMap(fn(array $month): array => [$month['leads'], $month['reservations'], $month['sales']])->max()))
            <div class="crm-dashboard-chart" aria-label="Evolución comercial de los últimos seis meses">
                <div class="crm-dashboard-chart__scale">
                    <span>{{ $evolutionMax }}</span><span>{{ (int) round($evolutionMax / 2) }}</span><span>0</span>
                </div>
                <div class="crm-dashboard-chart__plot">
                    <div class="crm-dashboard-chart__gridlines"><i></i><i></i><i></i><i></i></div>
                    <div class="crm-dashboard-chart__months">
                        @foreach ($this->commercialEvolution as $month)
                            <div class="crm-dashboard-chart__month" wire:key="dashboard-month-{{ $month['label'] }}">
                                <div class="crm-dashboard-chart__bars">
                                    <i class="is-leads"
                                        style="height: {{ max(4, (int) round(($month['leads'] / $evolutionMax) * 100)) }}%"
                                        title="{{ $month['leads'] }} leads"></i>
                                    <i class="is-reservations"
                                        style="height: {{ max(4, (int) round(($month['reservations'] / $evolutionMax) * 100)) }}%"
                                        title="{{ $month['reservations'] }} reservas"></i>
                                    <i class="is-sales"
                                        style="height: {{ max(4, (int) round(($month['sales'] / $evolutionMax) * 100)) }}%"
                                        title="{{ $month['sales'] }} ventas"></i>
                                </div>
                                <span>{{ $month['label'] }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="crm-dashboard-legend">
                <span><i class="is-leads"></i>Leads</span>
                <span><i class="is-reservations"></i>Reservas</span>
                <span><i class="is-sales"></i>Ventas</span>
            </div>
        </section>

        <section class="crm-card crm-dashboard-funnel-card">
            <div class="crm-dashboard-section-heading">
                <div>
                    <p class="crm-eyebrow">Embudo de leads</p>
                    <h2 class="crm-section-title">Conversión por etapa</h2>
                    <p class="crm-module-description">Distribución actual de los leads visibles.</p>
                </div>
                <a class="crm-dashboard-link" href="{{ route('pipeline.index') }}" wire:navigate>Ver pipeline <i
                        class="bi bi-arrow-up-right"></i></a>
            </div>
            <div class="crm-dashboard-funnel">
                @forelse ($this->pipeline as $stage)
                    <div class="crm-dashboard-funnel__row" wire:key="dashboard-stage-{{ $stage['name'] }}">
                        <span>{{ $stage['name'] }}</span>
                        <div class="crm-dashboard-funnel__track"><i
                                style="width: {{ max(2, $stage['percentage']) }}%; background: {{ $stage['color'] }}"></i>
                        </div>
                        <strong>{{ $stage['count'] }}</strong>
                        <small>{{ $stage['percentage'] }}%</small>
                    </div>
                @empty
                    <div class="crm-empty">No hay etapas configuradas.</div>
                @endforelse
            </div>
        </section>
    </div>

    <section class="crm-card crm-dashboard-access-card">
        <div class="crm-dashboard-section-heading">
            <div>
                <p class="crm-eyebrow">Accesos por rol</p>
                <h2 class="crm-section-title">Permisos disponibles en el sistema</h2>
            </div>
            <p class="crm-module-description">Cada rol muestra únicamente el alcance permitido para el usuario actual.
            </p>
        </div>
        <div class="crm-dashboard-role-grid">
            @foreach ($this->roleCards as $role)
                <article class="crm-dashboard-role-card {{ $role['is_current'] ? 'is-current' : '' }}"
                    wire:key="dashboard-access-{{ $role['slug'] }}">
                    <div class="crm-dashboard-role-card__icon"><i class="bi {{ $role['icon'] }}" aria-hidden="true"></i>
                    </div>
                    <div class="crm-dashboard-role-card__body">
                        <div class="crm-dashboard-role-card__heading">
                            <h3>{{ $role['name'] }}</h3>
                            @if ($role['is_current'])
                                <span>Rol activo</span>
                            @endif
                        </div>
                        <p>{{ $role['description'] }}</p>
                        <ul>
                            @forelse ($role['permissions'] as $permission)
                                <li><i class="bi bi-check-circle-fill" aria-hidden="true"></i>{{ $permission }}</li>
                            @empty
                                <li><i class="bi bi-check-circle-fill" aria-hidden="true"></i>Sin permisos configurados</li>
                            @endforelse
                        </ul>
                        <small>{{ $role['permission_count'] }} permisos registrados</small>
                    </div>
                </article>
            @endforeach
        </div>
    </section>

    <div class="crm-dashboard-lower-grid">
        <section class="crm-card crm-dashboard-list-card">
            <div class="crm-dashboard-section-heading">
                <div>
                    <p class="crm-eyebrow">Últimos leads</p>
                    <h2 class="crm-section-title">Oportunidades recientes</h2>
                </div>
                <a class="crm-dashboard-link" href="{{ route('leads.index') }}" wire:navigate>Ver todos <i
                        class="bi bi-arrow-right"></i></a>
            </div>
            <div class="crm-dashboard-list">
                @forelse ($this->recentLeads as $lead)
                    <a class="crm-dashboard-list-row" href="{{ route('leads.show', $lead) }}" wire:navigate
                        wire:key="dashboard-lead-{{ $lead->id }}">
                        <span class="crm-dashboard-avatar">{{ Str::initials($lead->full_name, true) }}</span>
                        <span class="crm-dashboard-list-row__content"><strong>{{ $lead->full_name }}</strong><small>{{ $lead->source?->name ?? 'Sin origen' }}
                                · {{ $lead->property_type ?? 'Interés no definido' }}</small></span>
                        <span class="crm-badge crm-badge--info">{{ $lead->pipelineStatus?->name ?? 'Nuevo' }}</span>
                    </a>
                @empty
                    <div class="crm-empty">Todavía no hay leads registrados.</div>
                @endforelse
            </div>
        </section>

        <section class="crm-card crm-dashboard-list-card">
            <div class="crm-dashboard-section-heading">
                <div>
                    <p class="crm-eyebrow">Seguimientos de hoy</p>
                    <h2 class="crm-section-title">Agenda del equipo</h2>
                </div>
                <a class="crm-dashboard-link" href="{{ route('follow-ups.index') }}" wire:navigate>Ver todos <i
                        class="bi bi-arrow-right"></i></a>
            </div>
            <div class="crm-dashboard-list">
                @forelse ($this->todayFollowUps as $followUp)
                    <article class="crm-dashboard-list-row" wire:key="dashboard-follow-up-{{ $followUp->id }}">
                        <span class="crm-dashboard-time">{{ $followUp->scheduled_at->format('H:i') }}</span>
                        <span
                            class="crm-dashboard-list-row__content"><strong>{{ $followUp->lead?->full_name ?? 'Lead eliminado' }}</strong><small>{{ $followUp->type }}
                                · {{ $followUp->assignedUser?->name ?? 'Sin asignar' }}</small></span>
                        <span class="crm-badge crm-badge--warning">{{ $followUp->priorityLabel() }}</span>
                    </article>
                @empty
                    <div class="crm-empty">Sin seguimientos programados para hoy.</div>
                @endforelse
            </div>
        </section>

        <section class="crm-card crm-dashboard-list-card">
            <div class="crm-dashboard-section-heading">
                <div>
                    <p class="crm-eyebrow">Actividad reciente</p>
                    <h2 class="crm-section-title">Últimos movimientos</h2>
                </div>
                <a class="crm-dashboard-link" href="{{ route('reports.index') }}" wire:navigate>Ver reportes <i
                        class="bi bi-arrow-right"></i></a>
            </div>
            <div class="crm-dashboard-list">
                @forelse ($this->recentActivities as $activity)
                    <article class="crm-dashboard-activity-row" wire:key="dashboard-activity-{{ $activity->id }}">
                        <span class="crm-dashboard-activity-icon"><i class="bi bi-lightning-charge-fill"
                                aria-hidden="true"></i></span>
                        <span><strong>{{ $activity->title }}</strong><small>{{ $activity->lead?->full_name ?? 'Lead' }} ·
                                {{ $activity->user?->name ?? 'Sistema' }}</small></span>
                        <time
                            datetime="{{ $activity->created_at?->toIso8601String() }}">{{ $activity->created_at?->diffForHumans() }}</time>
                    </article>
                @empty
                    <div class="crm-empty">No hay actividad registrada.</div>
                @endforelse
            </div>
        </section>

        <section class="crm-card crm-dashboard-list-card crm-dashboard-alerts-card">
            <div class="crm-dashboard-section-heading">
                <div>
                    <p class="crm-eyebrow">Alertas administrativas</p>
                    <h2 class="crm-section-title">Requieren atención</h2>
                </div>
                <a class="crm-dashboard-link" href="{{ route('notifications.index') }}" wire:navigate>Ver todas <i
                        class="bi bi-arrow-right"></i></a>
            </div>
            <div class="crm-dashboard-alert-list">
                @foreach ($this->alerts as $alert)
                    <a class="crm-dashboard-alert crm-dashboard-alert--{{ $alert['tone'] }}" href="{{ $alert['href'] }}"
                        wire:navigate wire:key="dashboard-alert-{{ $alert['label'] }}">
                        <span class="crm-dashboard-alert__icon"><i class="bi {{ $alert['icon'] }}"
                                aria-hidden="true"></i></span>
                        <span><strong>{{ $alert['value'] }}
                                {{ $alert['label'] }}</strong><small>{{ $alert['description'] }}</small></span>
                        <i class="bi bi-chevron-right" aria-hidden="true"></i>
                    </a>
                @endforeach
            </div>
        </section>
    </div>
</section>