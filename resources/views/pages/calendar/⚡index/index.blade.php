@php
    use App\Enums\FollowUpStatus;
    use App\Enums\FollowUpType;
@endphp

<section class="crm-page crm-calendar-page">
    <header class="crm-page-header crm-calendar-page-header">
        <div>
            <p class="crm-eyebrow">Agenda</p>
            <h1 class="crm-module-title">Calendario</h1>
            <p class="crm-module-description">Organiza llamadas, visitas, reuniones y tareas comerciales del equipo.</p>
            <p class="crm-calendar-scope"><i class="bi bi-shield-check" aria-hidden="true"></i>
                {{ $this->currentRoleLabel }} · Datos visibles según tu rol y equipo</p>
        </div>
        <div class="crm-actions crm-calendar-header-actions">
            <flux:button icon="calendar-days" wire:click="today">Hoy</flux:button>
            <div class="crm-calendar-view-switcher" role="group" aria-label="Vista del calendario">
                @foreach (['day' => 'Día', 'week' => 'Semana', 'month' => 'Mes'] as $mode => $label)
                    <button type="button" class="crm-calendar-view-button {{ $viewMode === $mode ? 'is-active' : '' }}"
                        wire:click="setViewMode('{{ $mode }}')">{{ $label }}</button>
                @endforeach
            </div>
            <x-report-format-dropdown method="exportCalendar" />
            @can('create', \App\Models\FollowUp::class)
                <flux:button icon="plus" variant="primary" wire:click="create">Nuevo evento</flux:button>
            @endcan
        </div>
    </header>

    <section class="crm-calendar-stats crm-grid--stats">
        @foreach ($this->metrics as $metric)
            <article class="crm-card crm-calendar-stat crm-calendar-stat--{{ $metric['tone'] }}">
                <span class="crm-calendar-stat-icon"><i class="bi {{ $metric['icon'] }}" aria-hidden="true"></i></span>
                <div>
                    <p>{{ $metric['label'] }}</p>
                    <strong>{{ is_string($metric['value']) ? $metric['value'] : number_format($metric['value']) }}</strong><small>{{ $metric['detail'] }}</small>
                </div>
            </article>
        @endforeach
    </section>

    <section class="crm-card crm-calendar-filters">
        <div class="crm-calendar-filter-grid">
            <label><span>Desde</span><input type="date" wire:model.live="dateFrom"></label>
            <label><span>Hasta</span><input type="date" wire:model.live="dateTo"></label>
            <label><span>Estado</span><select wire:model.live="status">
                    <option value="">Todos</option>@foreach (FollowUpStatus::cases() as $case)
                    <option value="{{ $case->value }}">{{ $case->label() }}</option>@endforeach
                </select></label>
            <label><span>Asesor</span><select wire:model.live="assignedUser">
                    <option value="">Todos</option>@foreach ($this->advisors as $advisor)
                    <option value="{{ $advisor->id }}">{{ $advisor->name }}</option>@endforeach
                </select></label>
            <label><span>Tipo</span><select wire:model.live="type">
                    <option value="">Todos</option>@foreach (FollowUpType::cases() as $case)
                    <option value="{{ $case->value }}">{{ $case->label() }}</option>@endforeach
                </select></label>
            <label class="crm-calendar-filter-search"><span>Buscar</span><span class="crm-calendar-search-input"><i
                        class="bi bi-search" aria-hidden="true"></i><input type="search"
                        wire:model.live.debounce.300ms="search" placeholder="Buscar eventos..."></span></label>
            <button type="button" class="crm-calendar-clear" wire:click="resetFilters"><i
                    class="bi bi-arrow-counterclockwise" aria-hidden="true"></i> Limpiar filtros</button>
        </div>
    </section>

    <section class="crm-calendar-main-grid">
        <div class="crm-calendar-primary-column">
            <section class="crm-card crm-calendar-board-card">
                <div class="crm-calendar-board-heading">
                    <div>
                        <h2>{{ $this->rangeLabel }}</h2>
                        <p>{{ $this->calendarEvents->count() }} eventos visibles en el periodo</p>
                    </div>
                    <div class="crm-calendar-board-nav"><button type="button" wire:click="previousPeriod"
                            aria-label="Periodo anterior"><i class="bi bi-chevron-left"></i></button><button
                            type="button" wire:click="today">Hoy</button><button type="button" wire:click="nextPeriod"
                            aria-label="Siguiente periodo"><i class="bi bi-chevron-right"></i></button></div>
                </div>

                @if ($viewMode === 'week')
                    <div class="crm-calendar-week-scroll">
                        <div class="crm-calendar-week-grid">
                            <div class="crm-calendar-week-header">
                                <div class="crm-calendar-corner">Hora</div>@foreach ($this->weekDays as $day)<button
                                    type="button" class="crm-calendar-day-header {{ $day['isToday'] ? 'is-today' : '' }}"
                                wire:click="chooseDate('{{ $day['date'] }}')"><span>{{ $day['short'] }}</span><strong>{{ $day['day'] }}</strong><small>{{ $day['month'] }}</small></button>@endforeach
                            </div>
                            <div class="crm-calendar-week-body">
                                <div class="crm-calendar-time-column">
                                    @foreach ($this->hours as $hour)<span>{{ str_pad((string) $hour, 2, '0', STR_PAD_LEFT) }}:00</span>@endforeach
                                </div>@foreach ($this->weekDays as $day)
                                    <div class="crm-calendar-day-column {{ $day['isToday'] ? 'is-today' : '' }}">
                                        @foreach ($this->hours as $hour)<i style="top: {{ ($hour - 8) * 76 }}px"></i>@endforeach
                                        @foreach (($this->eventsByDay[$day['date']] ?? collect()) as $event)
                                            <article
                                                class="crm-calendar-event {{ $this->typeClass($event->type) }} {{ $this->statusClass($event) }}"
                                                style="{{ $this->eventStyle($event) }}" wire:key="calendar-event-{{ $event->id }}">
                                                <div class="crm-calendar-event-time">{{ $event->scheduled_at?->format('H:i') }}
                                                </div><strong><i class="bi {{ $this->typeIcon($event->type) }}"
                                                        aria-hidden="true"></i>
                                                    {{ $event->typeLabel() }}</strong><span>{{ $event->lead?->full_name ?? 'Lead sin nombre' }}</span><small>{{ $event->assignedUser?->name ?? 'Sin asesor' }}</small>
                                                <div class="crm-calendar-event-actions">@can('update', $event)<button type="button"
                                                    wire:click="edit({{ $event->id }})" aria-label="Editar evento"><i
                                                        class="bi bi-pencil"></i></button>@if ($event->status === FollowUpStatus::Pending->value)<button
                                                            type="button" wire:click="complete({{ $event->id }})"
                                                        aria-label="Completar evento"><i class="bi bi-check2"></i></button>@endif
                                                @endcan</div>
                                        </article>@endforeach
                                </div>@endforeach
                            </div>
                        </div>
                    </div>
                @elseif ($viewMode === 'month')
                    <div class="crm-calendar-month-grid">
                        <div class="crm-calendar-month-weekdays">
                            @foreach (['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'] as $weekday)<span>{{ $weekday }}</span>@endforeach
                        </div>
                        <div class="crm-calendar-month-days">@foreach ($this->monthDays as $day)<button type="button"
                            class="crm-calendar-month-day {{ $day['isCurrentMonth'] ? '' : 'is-outside' }} {{ $day['isToday'] ? 'is-today' : '' }}"
                            wire:click="chooseDate('{{ $day['date'] }}')"><strong>{{ $day['day'] }}</strong>@foreach (($this->eventsByDay[$day['date']] ?? collect())->take(3) as $event)<span
                                class="crm-calendar-month-event {{ $this->typeClass($event->type) }}"><i
                                    class="bi {{ $this->typeIcon($event->type) }}"></i>{{ $event->scheduled_at?->format('H:i') }}
                        {{ $event->lead?->full_name }}</span>@endforeach</button>@endforeach</div>
                    </div>
                @else
                    <div class="crm-calendar-day-view">@forelse ($this->agendaForSelectedDay as $event)
                        <article class="crm-calendar-day-event {{ $this->typeClass($event->type) }}"><span
                                class="crm-calendar-day-event-time">{{ $event->scheduled_at?->format('H:i') }}</span><span
                                class="crm-calendar-event-icon"><i
                                    class="bi {{ $this->typeIcon($event->type) }}"></i></span>
                            <div><strong>{{ $event->typeLabel() }} · {{ $event->lead?->full_name }}</strong>
                                <p>{{ $event->note ?: 'Actividad comercial programada' }}</p>
                                <small>{{ $event->assignedUser?->name ?? 'Sin asesor' }} ·
                                    {{ $event->statusLabel() }}</small>
                            </div>
                            <div class="crm-calendar-day-event-actions">@can('update', $event)<button type="button"
                                wire:click="edit({{ $event->id }})"><i
                                    class="bi bi-pencil"></i></button>@if ($event->status === FollowUpStatus::Pending->value)<button
                                        type="button" wire:click="complete({{ $event->id }})"><i
                            class="bi bi-check2"></i></button>@endif @endcan</div>
                    </article>@empty<div class="crm-empty"><i class="bi bi-calendar-x"></i><strong>No hay actividades
                        para este día.</strong><span>Prueba otro día o crea un nuevo evento.</span></div>@endforelse
                    </div>
                @endif
            </section>

            <section class="crm-card crm-calendar-recent-card">
                <div class="crm-calendar-section-heading">
                    <div>
                        <h2><i class="bi bi-clock-history" aria-hidden="true"></i> Actividad reciente</h2>
                        <p>Últimas actividades registradas en el calendario.</p>
                    </div><a href="{{ route('follow-ups.index') }}" wire:navigate>Ver todas <i
                            class="bi bi-arrow-right"></i></a>
                </div>
                <div class="crm-calendar-recent-table">
                    <div class="crm-calendar-recent-row crm-calendar-recent-row--head"><span>Fecha y
                            hora</span><span>Tipo</span><span>Lead</span><span>Asesor</span><span>Estado</span></div>
                    @forelse ($this->recentEvents as $event)
                        <div class="crm-calendar-recent-row" wire:key="recent-calendar-{{ $event->id }}">
                            <span>{{ $event->scheduled_at?->format('d/m/Y H:i') }}</span><span
                                class="crm-calendar-type-cell {{ $this->typeClass($event->type) }}"><i
                                    class="bi {{ $this->typeIcon($event->type) }}"></i>{{ $event->typeLabel() }}</span><span><strong>{{ $event->lead?->full_name }}</strong><small>{{ $event->lead?->phone }}</small></span><span>{{ $event->assignedUser?->name ?? 'Sin asesor' }}</span><span
                                class="crm-calendar-status {{ $this->statusClass($event) }}">{{ $this->displayStatus($event) }}</span>
                    </div>@empty<div class="crm-empty">Todavía no hay actividad registrada.</div>@endforelse
                </div>
            </section>
        </div>

        <aside class="crm-calendar-sidebar">
            <section class="crm-card crm-calendar-mini-card">
                <div class="crm-calendar-sidebar-heading">
                    <h2>{{ $this->cursorCarbon()->locale('es')->translatedFormat('F Y') }}</h2>
                    <div><button type="button" wire:click="previousMonth"><i
                                class="bi bi-chevron-left"></i></button><button type="button" wire:click="nextMonth"><i
                                class="bi bi-chevron-right"></i></button></div>
                </div>
                <div class="crm-calendar-mini-weekdays">
                    @foreach (['L', 'M', 'X', 'J', 'V', 'S', 'D'] as $weekday)<span>{{ $weekday }}</span>@endforeach
                </div>
                <div class="crm-calendar-mini-days">@foreach ($this->monthDays as $day)<button type="button"
                    class="{{ !$day['isCurrentMonth'] ? 'is-outside' : '' }} {{ $day['isToday'] ? 'is-today' : '' }} {{ $day['date'] === $this->cursorDate ? 'is-selected' : '' }}"
                wire:click="chooseDate('{{ $day['date'] }}')">{{ $day['day'] }}</button>@endforeach</div>
            </section>
            <section class="crm-card crm-calendar-agenda-card">
                <div class="crm-calendar-section-heading">
                    <div>
                        <h2>Agenda del día</h2>
                        <p>{{ $this->cursorCarbon()->locale('es')->translatedFormat('l, d \d\e F \d\e Y') }}</p>
                    </div><a href="{{ route('follow-ups.index') }}" wire:navigate>Ver todos
                        ({{ $this->agendaForSelectedDay->count() }})</a>
                </div>
                <div class="crm-calendar-agenda-list">@forelse ($this->agendaForSelectedDay->take(5) as $event)
                    <article class="crm-calendar-agenda-item">
                        <time>{{ $event->scheduled_at?->format('H:i') }}</time><span
                            class="crm-calendar-agenda-icon {{ $this->typeClass($event->type) }}"><i
                                class="bi {{ $this->typeIcon($event->type) }}"></i></span>
                        <div><strong>{{ $event->typeLabel() }}</strong><small>{{ $event->lead?->full_name }}</small>
                        </div><button type="button" wire:click="edit({{ $event->id }})" aria-label="Editar evento"><i
                                class="bi bi-three-dots-vertical"></i></button>
                </article>@empty<div class="crm-calendar-mini-empty">No hay eventos para este día.</div>@endforelse
                </div>
            </section>
            <section class="crm-card crm-calendar-upcoming-card">
                <div class="crm-calendar-section-heading">
                    <div>
                        <h2>Próximas actividades</h2>
                        <p>Lo que sigue en tu agenda.</p>
                    </div><a href="{{ route('follow-ups.index') }}" wire:navigate>Ver todas</a>
                </div>
                <div class="crm-calendar-upcoming-list">@forelse ($this->upcomingEvents as $event)
                    <article><span
                            class="crm-calendar-upcoming-date">{{ $event->scheduled_at?->format('d') }}<small>{{ $event->scheduled_at?->locale('es')->isoFormat('MMM') }}</small></span><span
                            class="crm-calendar-agenda-icon {{ $this->typeClass($event->type) }}"><i
                                class="bi {{ $this->typeIcon($event->type) }}"></i></span>
                        <div><strong>{{ $event->typeLabel() }} -
                                {{ $event->lead?->full_name }}</strong><small>{{ $event->scheduled_at?->format('H:i') }}
                                · {{ $event->assignedUser?->name ?? 'Sin asesor' }}</small></div>
                </article>@empty<div class="crm-calendar-mini-empty">No hay actividades próximas.</div>@endforelse
                </div>
            </section>
            <section class="crm-card crm-calendar-legend-card">
                <h2>Leyenda de eventos</h2>
                <div class="crm-calendar-legend-grid">@foreach (FollowUpType::cases() as $case)<span><i
                class="crm-calendar-legend-dot {{ $this->typeClass($case->value) }}"></i>{{ $case->label() }}</span>@endforeach
                </div>
            </section>
        </aside>
    </section>

    @if ($showForm)
        <div class="crm-calendar-modal-layer" wire:key="calendar-form-modal">
            <div class="crm-calendar-modal-backdrop" wire:click="closeForm"></div>
            <section class="crm-card crm-calendar-form-modal" role="dialog" aria-modal="true"
                aria-labelledby="calendar-form-title">
                <div class="crm-calendar-form-heading">
                    <div>
                        <p class="crm-eyebrow">Agenda comercial</p>
                        <h2 id="calendar-form-title">{{ $editingId ? 'Editar evento' : 'Nuevo evento' }}</h2>
                        <p>Programa una actividad y asígnala al responsable correspondiente.</p>
                    </div><button type="button" wire:click="closeForm" aria-label="Cerrar"><i
                            class="bi bi-x-lg"></i></button>
                </div>
                <div class="crm-calendar-form-grid"><label><span>Lead <em>*</em></span><select wire:model="form.lead_id">
                            <option value="">Selecciona un lead</option>@foreach ($this->leads as $lead)
                            <option value="{{ $lead->id }}">{{ $lead->full_name }} · {{ $lead->phone }}</option>@endforeach
                        </select>@error('form.lead_id')<small>{{ $message }}</small>@enderror</label><label><span>Responsable</span><select
                            wire:model="form.assigned_user_id">@foreach ($this->advisors as $advisor)
                            <option value="{{ $advisor->id }}">{{ $advisor->name }}</option>@endforeach
                        </select></label><label><span>Tipo de evento <em>*</em></span><select
                            wire:model="form.type">@foreach (FollowUpType::cases() as $case)
                            <option value="{{ $case->value }}">{{ $case->label() }}</option>@endforeach
                        </select></label><label><span>Fecha y hora <em>*</em></span><input type="datetime-local"
                            wire:model="form.scheduled_at">@error('form.scheduled_at')<small>{{ $message }}</small>@enderror</label><label><span>Prioridad</span><select
                            wire:model="form.priority">@foreach (FollowUpPriority::cases() as $case)
                            <option value="{{ $case->value }}">{{ $case->label() }}</option>@endforeach
                        </select></label><label class="crm-calendar-form-note"><span>Notas</span><textarea
                            wire:model="form.note" rows="3"
                            placeholder="Añade contexto para el equipo..."></textarea></label></div>
                <div class="crm-calendar-form-actions"><button type="button" class="crm-calendar-secondary-button"
                        wire:click="closeForm">Cancelar</button><button type="button" class="crm-calendar-primary-button"
                        wire:click="save" wire:loading.attr="disabled"><i class="bi bi-check2"></i>
                        {{ $editingId ? 'Guardar cambios' : 'Crear evento' }}</button></div>
            </section>
        </div>
    @endif
</section>