@php
    use App\Enums\FollowUpPriority;
    use App\Enums\FollowUpStatus;
    use App\Enums\FollowUpType;
@endphp

<section class="crm-page crm-follow-ups-page">
    <header class="crm-page-header crm-follow-ups-page-header">
        <div>
            <p class="crm-eyebrow">Comercial</p>
            <h1 class="crm-module-title">Seguimientos</h1>
            <p class="crm-module-description">Controla tareas comerciales por lead, asesor, prioridad, fecha y cumplimiento.</p>
            <p class="crm-follow-ups-scope"><i class="bi bi-shield-check" aria-hidden="true"></i> {{ $this->currentRoleLabel }} · Datos visibles según tu rol y equipo</p>
        </div>
        <div class="crm-actions crm-follow-ups-header-actions">
            <flux:button icon="calendar-days" :href="route('calendar.index')" wire:navigate>Calendario</flux:button>
            <x-report-format-dropdown method="exportFollowUps" />
            @can('create', \App\Models\FollowUp::class)
                <flux:button icon="plus" variant="primary" wire:click="create">Nuevo seguimiento</flux:button>
            @endcan
        </div>
    </header>

    <section class="crm-follow-ups-stats" aria-label="Resumen de seguimientos">
        @foreach ($this->metrics as $metric)
            <article class="crm-follow-up-stat" wire:key="follow-up-stat-{{ $metric['key'] }}">
                <span class="crm-follow-up-stat-icon is-{{ $metric['tone'] }}"><i class="bi {{ $metric['icon'] }}" aria-hidden="true"></i></span>
                <span>{{ $metric['label'] }}</span>
                <strong>{{ $metric['value'] }}</strong>
                <small><i class="bi bi-arrow-up-right" aria-hidden="true"></i> {{ $metric['change'] }} <em>{{ $metric['comparison'] }}</em></small>
            </article>
        @endforeach
    </section>

    <section class="crm-card crm-follow-ups-filters">
        <div class="crm-follow-ups-filter-heading">
            <h2><i class="bi bi-funnel" aria-hidden="true"></i> Filtros de búsqueda</h2>
            <flux:button size="sm" variant="ghost" icon="arrow-path" wire:click="resetFilters">Limpiar filtros</flux:button>
        </div>
        <div class="crm-follow-ups-filter-grid">
            <flux:input wire:model.live.debounce.350ms="search" label="Buscar lead" placeholder="Nombre o teléfono..." />
            <flux:select wire:model.live="status" label="Estado"><option value="">Todos</option>@foreach (FollowUpStatus::cases() as $case)<option value="{{ $case->value }}" wire:key="follow-status-{{ $case->value }}">{{ $case->label() }}</option>@endforeach</flux:select>
            <flux:select wire:model.live="priority" label="Prioridad"><option value="">Todas</option>@foreach (FollowUpPriority::cases() as $case)<option value="{{ $case->value }}" wire:key="follow-priority-{{ $case->value }}">{{ $case->label() }}</option>@endforeach</flux:select>
            <flux:select wire:model.live="assignedUser" label="Asesor"><option value="">Todos</option>@foreach ($this->advisors as $advisor)<option value="{{ $advisor->id }}" wire:key="follow-advisor-{{ $advisor->id }}">{{ $advisor->name }}</option>@endforeach</flux:select>
            <flux:select wire:model.live="type" label="Tipo"><option value="">Todos</option>@foreach (FollowUpType::cases() as $case)<option value="{{ $case->value }}" wire:key="follow-type-{{ $case->value }}">{{ $case->label() }}</option>@endforeach</flux:select>
            <div class="crm-follow-ups-date-range"><flux:input wire:model.live="dateFrom" label="Desde" type="date" /><span>—</span><flux:input wire:model.live="dateTo" label="Hasta" type="date" /></div>
        </div>
    </section>

    @if ($showForm)
        <div class="crm-form-modal-layer" wire:key="follow-up-form-modal" wire:keydown.escape="$set('showForm', false)" tabindex="-1">
            <button type="button" class="crm-form-modal-backdrop" wire:click="$set('showForm', false)" aria-label="Cerrar formulario"></button>
        <section class="crm-card crm-panel-pad crm-follow-up-form-card crm-form-modal-dialog" role="dialog" aria-modal="true">
            <div class="crm-section-heading"><div><p class="crm-eyebrow">{{ $editingId ? 'Edición' : 'Agenda' }}</p><h2 class="crm-section-title">{{ $editingId ? 'Editar seguimiento' : 'Nuevo seguimiento' }}</h2></div><flux:button icon="x-mark" wire:click="$set('showForm', false)">Cerrar</flux:button></div>
            <form wire:submit="save" class="crm-form-stack">
                <div class="crm-form-grid">
                    <flux:select wire:model="form.lead_id" label="Lead" required><option value="">Seleccionar</option>@foreach ($this->leads as $lead)<option value="{{ $lead->id }}" wire:key="follow-form-lead-{{ $lead->id }}">{{ $lead->full_name }} - {{ $lead->phone }}</option>@endforeach</flux:select>
                    <flux:select wire:model="form.assigned_user_id" label="Asesor"><option value="">Usar asesor del lead</option>@foreach ($this->advisors as $advisor)<option value="{{ $advisor->id }}" wire:key="follow-form-advisor-{{ $advisor->id }}">{{ $advisor->name }}</option>@endforeach</flux:select>
                    <flux:select wire:model="form.type" label="Tipo">@foreach (FollowUpType::cases() as $case)<option value="{{ $case->value }}" wire:key="follow-form-type-{{ $case->value }}">{{ $case->label() }}</option>@endforeach</flux:select>
                    <flux:select wire:model="form.priority" label="Prioridad">@foreach (FollowUpPriority::cases() as $case)<option value="{{ $case->value }}" wire:key="follow-form-priority-{{ $case->value }}">{{ $case->label() }}</option>@endforeach</flux:select>
                    <flux:input wire:model="form.scheduled_at" type="datetime-local" label="Fecha y hora" required />
                </div>
                <flux:textarea wire:model="form.note" label="Nota / próxima acción" />
                <div class="crm-form-actions"><flux:button type="button" wire:click="$set('showForm', false)">Cancelar</flux:button><flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="save">{{ $editingId ? 'Guardar cambios' : 'Programar seguimiento' }}</flux:button></div>
            </form>
        </section>
        </div>
    @endif

    <nav class="crm-follow-up-tabs" aria-label="Segmentos de seguimientos">
        @foreach ($this->followUpTabs as $key => $tabItem)
            <button type="button" class="crm-follow-up-tab {{ $tab === $key ? 'is-active' : '' }}" wire:click="setTab('{{ $key }}')" wire:key="follow-tab-{{ $key }}" aria-current="{{ $tab === $key ? 'page' : 'false' }}"><i class="bi {{ $tabItem['icon'] }}" aria-hidden="true"></i><span>{{ $tabItem['label'] }}</span><strong>{{ number_format($tabItem['count']) }}</strong></button>
        @endforeach
    </nav>

    <section class="crm-card crm-follow-ups-table-card">
        <div class="crm-follow-ups-table-heading"><div><h2>Seguimientos ({{ number_format($this->followUpCount) }})</h2><p>Controla cada tarea y registra la próxima acción comercial.</p></div><span><i class="bi bi-database-check" aria-hidden="true"></i> Datos actualizados</span></div>
        <div class="crm-table-wrap crm-follow-ups-table-wrap">
            <table class="crm-table crm-follow-ups-table">
                <thead><tr><th aria-label="Seleccionar"></th><th>Fecha / hora</th><th>Lead</th><th>Tipo</th><th>Prioridad</th><th>Asesor</th><th>Canal</th><th>Estado</th><th>Próxima acción</th><th>Acciones</th></tr></thead>
                <tbody>
                    @forelse ($this->followUps as $item)
                        <tr wire:key="follow-up-row-{{ $item->id }}">
                            <td><input class="crm-follow-up-checkbox" type="checkbox" aria-label="Seleccionar seguimiento"></td>
                            <td><strong class="crm-follow-up-date">{{ $item->scheduled_at?->format('d/m/Y') }}</strong><small>{{ $item->scheduled_at?->format('H:i') }}</small></td>
                            <td><a class="crm-follow-up-person" href="{{ route('leads.show', $item->lead) }}" wire:navigate><span class="crm-follow-up-avatar is-{{ $this->avatarTone($item->lead_id) }}">{{ Str::initials($item->lead?->full_name ?? 'Lead', true) }}</span><span><strong>{{ $item->lead?->full_name ?? 'Lead eliminado' }}</strong><small>{{ $item->lead?->phone }}</small></span></a></td>
                            <td><span class="crm-follow-up-type {{ $this->typeClass($item->type) }}"><i class="bi {{ $this->typeIcon($item->type) }}" aria-hidden="true"></i>{{ $item->typeLabel() }}</span></td>
                            <td><span class="crm-follow-up-priority {{ $this->priorityClass($item->priority) }}"><i class="bi bi-person-fill" aria-hidden="true"></i>{{ $item->priorityLabel() }}</span></td>
                            <td><span class="crm-follow-up-assignee"><i class="bi bi-person-circle" aria-hidden="true"></i>{{ $item->assignedUser?->name ?? 'Sin asesor' }}</span></td>
                            <td><span class="crm-follow-up-channel"><i class="bi {{ $this->typeIcon($item->type) }}" aria-hidden="true"></i>{{ $item->typeLabel() }}</span></td>
                            <td><span class="crm-follow-up-status {{ $this->statusClass($item) }}"><i class="bi bi-circle-fill" aria-hidden="true"></i>{{ $this->displayStatus($item) }}</span></td>
                            <td><span class="crm-follow-up-next-action">{{ $this->nextAction($item) }}</span></td>
                            <td><div class="crm-follow-up-actions"><flux:button size="sm" icon="eye" :href="route('leads.show', $item->lead)" wire:navigate title="Ver lead" aria-label="Ver lead"></flux:button>@can('update', $item)<flux:button size="sm" icon="pencil-square" wire:click="edit({{ $item->id }})" title="Editar seguimiento" aria-label="Editar seguimiento"></flux:button>@if ($item->status === FollowUpStatus::Pending->value)<flux:button size="sm" icon="check" wire:click="complete({{ $item->id }})" title="Completar" aria-label="Completar seguimiento"></flux:button><flux:button size="sm" icon="x-mark" wire:click="cancel({{ $item->id }})" wire:confirm="¿Cancelar este seguimiento?" title="Cancelar" aria-label="Cancelar seguimiento"></flux:button>@endif @endcan</div></td>
                        </tr>
                    @empty
                        <tr><td colspan="10"><div class="crm-empty"><i class="bi bi-calendar-x" aria-hidden="true"></i><strong>No hay seguimientos con estos filtros.</strong><span>Prueba limpiando los filtros o cambia de segmento.</span></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <footer class="crm-follow-ups-pagination"><span>Mostrando {{ $this->followUps->count() }} de {{ number_format($this->followUpCount) }} seguimientos</span><div class="crm-follow-ups-pagination-buttons"><button type="button" wire:click="goToPage({{ max(1, $page - 1) }})" @disabled($page <= 1) aria-label="Página anterior"><i class="bi bi-chevron-left" aria-hidden="true"></i></button>@foreach ($this->pageLinks as $pageLink)<button type="button" class="{{ $page === $pageLink ? 'is-active' : '' }}" wire:click="goToPage({{ $pageLink }})" wire:key="follow-page-{{ $pageLink }}">{{ $pageLink }}</button>@endforeach<button type="button" wire:click="goToPage({{ min($this->totalPages, $page + 1) }})" @disabled($page >= $this->totalPages) aria-label="Página siguiente"><i class="bi bi-chevron-right" aria-hidden="true"></i></button></div></footer>
    </section>

    <div class="crm-follow-ups-bottom-grid">
        <section class="crm-card crm-follow-ups-list-card"><div class="crm-follow-ups-card-heading"><div><h2><i class="bi bi-clock-history" aria-hidden="true"></i> Actividad reciente</h2><p>Últimas acciones registradas.</p></div><flux:button size="sm" variant="ghost" wire:click="$set('tab', 'all')">Ver todas <i class="bi bi-arrow-right" aria-hidden="true"></i></flux:button></div><div class="crm-follow-ups-activity-list">@forelse ($this->recentFollowUps as $item)<article class="crm-follow-up-activity" wire:key="recent-follow-{{ $item->id }}"><span class="crm-follow-up-activity-icon is-{{ $this->avatarTone($item->id) }}"><i class="bi {{ $this->typeIcon($item->type) }}" aria-hidden="true"></i></span><div><strong>{{ $item->assignedUser?->name ?? 'Sistema' }}</strong><span>{{ $item->typeLabel() }} con {{ $item->lead?->full_name }}</span><small>{{ $item->updated_at?->diffForHumans() }}</small></div></article>@empty<div class="crm-follow-ups-mini-empty">No hay actividad reciente.</div>@endforelse</div></section>
        <section class="crm-card crm-follow-ups-list-card"><div class="crm-follow-ups-card-heading"><div><h2><i class="bi bi-bell" aria-hidden="true"></i> Alertas y pendientes</h2><p>Prioridades que requieren atención.</p></div><flux:button size="sm" variant="ghost" wire:click="setTab('overdue')">Ver vencidos <i class="bi bi-arrow-right" aria-hidden="true"></i></flux:button></div><div class="crm-follow-ups-alert-list">@foreach ($this->alerts as $alert)<article class="crm-follow-up-alert" wire:key="follow-alert-{{ $alert['label'] }}"><span class="crm-follow-up-alert-icon is-{{ $alert['tone'] }}"><i class="bi {{ $alert['icon'] }}" aria-hidden="true"></i></span><div><strong>{{ number_format($alert['value']) }} {{ $alert['label'] }}</strong><small>{{ $alert['description'] }}</small></div><i class="bi bi-chevron-right" aria-hidden="true"></i></article>@endforeach</div></section>
        <section class="crm-card crm-follow-ups-list-card"><div class="crm-follow-ups-card-heading"><div><h2><i class="bi bi-calendar3" aria-hidden="true"></i> Agenda del día</h2><p>{{ now()->translatedFormat('l, d \d\e F \d\e Y') }}</p></div><flux:button size="sm" variant="ghost" :href="route('calendar.index')" wire:navigate>Ver calendario <i class="bi bi-arrow-right" aria-hidden="true"></i></flux:button></div><div class="crm-follow-ups-agenda-list">@forelse ($this->agendaToday as $item)<article class="crm-follow-up-agenda" wire:key="agenda-follow-{{ $item->id }}"><time>{{ $item->scheduled_at?->format('H:i') }}</time><span class="crm-follow-up-agenda-icon {{ $this->typeClass($item->type) }}"><i class="bi {{ $this->typeIcon($item->type) }}" aria-hidden="true"></i></span><div><strong>{{ $item->typeLabel() }} - {{ $item->lead?->full_name }}</strong><small>{{ $item->note ?: 'Seguimiento programado' }}</small></div></article>@empty<div class="crm-follow-ups-mini-empty">No hay eventos pendientes para hoy.</div>@endforelse</div></section>
    </div>
</section>
