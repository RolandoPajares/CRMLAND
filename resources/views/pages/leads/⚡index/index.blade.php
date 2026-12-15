<section class="crm-page crm-leads-page">
    <header class="crm-page-header crm-leads-page-header">
        <div>
            <p class="crm-eyebrow">Comercial</p>
            <h1 class="crm-module-title">Leads</h1>
            <p class="crm-module-description">Clientes potenciales, origen, etapa y asesor responsable.</p>
            <p class="crm-leads-scope"><i class="bi bi-shield-check" aria-hidden="true"></i> {{ $this->currentRoleLabel }} · Datos visibles según tu rol y equipo</p>
        </div>
        <div class="crm-actions crm-leads-header-actions">
            <flux:button icon="arrow-path" wire:click="$refresh" wire:loading.attr="disabled">Actualizar</flux:button>
            <x-report-format-dropdown method="exportLeads" />
            @can('create', \App\Models\Lead::class)
                <flux:dropdown position="bottom" align="end">
                    <flux:button icon="arrow-up-tray" variant="outline">Importar</flux:button>
                    <flux:menu>
                        <flux:menu.item as="button" type="button" icon="arrow-up-tray" wire:click="openImport">Importar archivo Excel/CSV</flux:menu.item>
                        <flux:menu.item as="button" type="button" icon="arrow-down-tray" wire:click="downloadImportTemplate">Descargar plantilla</flux:menu.item>
                    </flux:menu>
                </flux:dropdown>
                <flux:button icon="plus" variant="primary" wire:click="create">Nuevo lead</flux:button>
            @endcan
        </div>
    </header>

    <section class="crm-leads-stats" aria-label="Resumen de leads">
        @foreach ($this->leadStats as $stat)
            <article class="crm-lead-stat-card" wire:key="lead-stat-{{ $stat['key'] }}">
                <span class="crm-lead-stat-icon is-{{ $stat['tone'] }}"><i class="bi {{ $stat['icon'] }}" aria-hidden="true"></i></span>
                <span class="crm-lead-stat-label">{{ $stat['label'] }}</span>
                <strong>{{ $stat['value'] }}</strong>
                <span class="crm-lead-stat-trend {{ str_starts_with($stat['change'], '-') ? 'is-negative' : '' }}"><i class="bi bi-arrow-up-right" aria-hidden="true"></i> {{ $stat['change'] }}</span>
                <small>{{ $stat['comparison'] }}</small>
            </article>
        @endforeach
    </section>

    <section class="crm-card crm-leads-filters">
        <div class="crm-leads-card-heading">
            <div>
                <h2 class="crm-section-title"><i class="bi bi-search" aria-hidden="true"></i> Filtros de búsqueda</h2>
                <p>Combina los filtros para encontrar rápidamente una oportunidad.</p>
            </div>
            <flux:button size="sm" variant="ghost" icon="arrow-path" wire:click="resetFilters">Limpiar filtros</flux:button>
        </div>
        <div class="crm-leads-filter-grid">
            <flux:input wire:model.live.debounce.350ms="search" label="Buscar" placeholder="Nombre, teléfono o correo..." />
            <flux:select wire:model.live="source" label="Origen">
                <option value="">Todos</option>
                @foreach ($this->sources as $item)
                    <option value="{{ $item->id }}" wire:key="lead-source-filter-{{ $item->id }}">{{ $item->name }}</option>
                @endforeach
            </flux:select>
            <flux:select wire:model.live="stage" label="Etapa">
                <option value="">Todas</option>
                @foreach ($this->statuses as $item)
                    <option value="{{ $item->id }}" wire:key="lead-stage-filter-{{ $item->id }}">{{ $item->name }}</option>
                @endforeach
            </flux:select>
            <flux:select wire:model.live="assignedUser" label="Asesor">
                <option value="">Todos</option>
                @foreach ($this->advisors as $advisor)
                    <option value="{{ $advisor->id }}" wire:key="lead-advisor-filter-{{ $advisor->id }}">{{ $advisor->name }}</option>
                @endforeach
            </flux:select>
            <flux:input wire:model.live.debounce.350ms="district" label="Zona / Distrito" placeholder="Todos" />
            <div class="crm-leads-date-range">
                <flux:input wire:model.live="dateFrom" label="Desde" type="date" />
                <span aria-hidden="true">—</span>
                <flux:input wire:model.live="dateTo" label="Hasta" type="date" />
            </div>
        </div>
    </section>

    @if ($showForm)
        <div class="crm-form-modal-layer" wire:key="lead-form-modal" wire:keydown.escape="$set('showForm', false)" tabindex="-1">
            <button type="button" class="crm-form-modal-backdrop" wire:click="$set('showForm', false)" aria-label="Cerrar formulario"></button>
        <section class="crm-card crm-panel-pad crm-leads-form-card crm-form-modal-dialog" role="dialog" aria-modal="true">
            <div class="crm-section-heading">
                <div><p class="crm-eyebrow">{{ $editingId ? 'Edición' : 'Registro' }}</p><h2 class="crm-section-title">{{ $editingId ? 'Editar lead' : 'Nuevo lead' }}</h2></div>
                <flux:button icon="x-mark" wire:click="$set('showForm', false)">Cerrar</flux:button>
            </div>
            <form wire:submit="save" class="crm-form-stack">
                <div class="crm-form-grid">
                    <flux:input wire:model="form.first_name" label="Nombre" required />
                    <flux:input wire:model="form.last_name" label="Apellido" />
                    <flux:input wire:model="form.phone" label="Teléfono" required />
                    <flux:input wire:model="form.email" label="Correo" type="email" />
                    <flux:select wire:model="form.source_id" label="Origen" required>@foreach ($this->sources as $item)<option value="{{ $item->id }}" wire:key="lead-form-source-{{ $item->id }}">{{ $item->name }}</option>@endforeach</flux:select>
                    <flux:select wire:model="form.status_id" label="Etapa" required>@foreach ($this->statuses as $item)<option value="{{ $item->id }}" wire:key="lead-form-stage-{{ $item->id }}">{{ $item->name }}</option>@endforeach</flux:select>
                    <flux:select wire:model="form.assigned_user_id" label="Asesor"><option value="">Sin asignar</option>@foreach ($this->advisors as $advisor)<option value="{{ $advisor->id }}" wire:key="lead-form-advisor-{{ $advisor->id }}">{{ $advisor->name }}</option>@endforeach</flux:select>
                    <flux:input wire:model="form.district" label="Distrito" />
                    <flux:input wire:model="form.property_type" label="Tipo de propiedad" />
                    <flux:input wire:model="form.budget_min" label="Presupuesto mínimo" type="number" step="0.01" />
                    <flux:input wire:model="form.budget_max" label="Presupuesto máximo" type="number" step="0.01" />
                    <flux:select wire:model="form.budget_currency" label="Moneda"><option value="PEN">PEN</option><option value="USD">USD</option></flux:select>
                </div>
                <flux:textarea wire:model="form.notes" label="Notas" />
                <div class="crm-form-actions">
                    <flux:button type="button" wire:click="$set('showForm', false)">Cancelar</flux:button>
                    <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="save">Guardar lead</flux:button>
                </div>
            </form>
        </section>
        </div>
    @endif

    @if ($showImportModal)
        <div class="crm-form-modal-layer" wire:key="lead-import-modal" wire:keydown.escape="$set('showImportModal', false)" tabindex="-1">
            <button type="button" class="crm-form-modal-backdrop" wire:click="$set('showImportModal', false)" aria-label="Cerrar importación"></button>
            <section class="crm-card crm-panel-pad crm-form-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="lead-import-title">
                <div class="crm-section-heading">
                    <div>
                        <p class="crm-eyebrow">Carga masiva</p>
                        <h2 id="lead-import-title" class="crm-section-title"><i class="bi bi-file-earmark-spreadsheet" aria-hidden="true"></i> Importar leads desde Excel</h2>
                        <p>Usa solo las columnas de la plantilla. Los identificadores, estados internos y fechas se generan automáticamente.</p>
                    </div>
                    <flux:button icon="x-mark" wire:click="$set('showImportModal', false)" aria-label="Cerrar">Cerrar</flux:button>
                </div>

                <div class="crm-lead-import-help">
                    <i class="bi bi-info-circle" aria-hidden="true"></i>
                    <span>Columnas: Nombre completo, Correo electrónico, Teléfono / WhatsApp, Estado de llamada, ¿Contestó? e Interés.</span>
                </div>

                <form wire:submit="importLeads" class="crm-form-stack">
                    <flux:input wire:model="importFile" type="file" label="Archivo Excel o CSV" accept=".xlsx,.csv" required />
                    @error('importFile') <flux:error name="importFile" /> @enderror
                    <div class="crm-form-actions">
                        <flux:button type="button" icon="arrow-down-tray" wire:click="downloadImportTemplate">Descargar plantilla</flux:button>
                        <flux:button type="button" wire:click="$set('showImportModal', false)">Cancelar</flux:button>
                        <flux:button type="submit" variant="primary" icon="arrow-up-tray" wire:loading.attr="disabled" wire:target="importLeads">Importar leads</flux:button>
                    </div>
                </form>

                @if ($importSummary)
                    <p class="crm-lead-import-summary"><i class="bi bi-check-circle-fill" aria-hidden="true"></i> {{ $importSummary }}</p>
                @endif
            </section>
        </div>
    @endif

    <nav class="crm-leads-tabs" aria-label="Segmentos de leads">
        @foreach ($this->leadTabs as $key => $item)
            <button type="button" class="crm-leads-tab {{ $tab === $key ? 'is-active' : '' }}" wire:click="setTab('{{ $key }}')" wire:key="lead-tab-{{ $key }}" aria-current="{{ $tab === $key ? 'page' : 'false' }}">
                <i class="bi {{ $item['icon'] }}" aria-hidden="true"></i>
                <span>{{ $item['label'] }}</span>
                <strong>{{ number_format($item['count']) }}</strong>
            </button>
        @endforeach
    </nav>

    <section class="crm-leads-highlights" aria-label="Pendientes de operación">
        @foreach ($this->highlights as $highlight)
            <article class="crm-lead-highlight" wire:key="lead-highlight-{{ $highlight['label'] }}">
                <span class="crm-lead-highlight-icon is-{{ $highlight['tone'] }}"><i class="bi {{ $highlight['icon'] }}" aria-hidden="true"></i></span>
                <div><strong>{{ number_format($highlight['value']) }} {{ $highlight['label'] }}</strong><small>{{ $highlight['description'] }}</small></div>
            </article>
        @endforeach
    </section>

    <section class="crm-card crm-leads-table-card">
        <div class="crm-leads-card-heading crm-leads-table-heading">
            <div>
                <h2 class="crm-section-title">Leads ({{ number_format($this->leadCount) }})</h2>
                <p>Gestiona el seguimiento de cada oportunidad y su próximo paso comercial.</p>
            </div>
            <span class="crm-leads-live-state"><i class="bi bi-database-check" aria-hidden="true"></i> Datos actualizados desde la base de datos</span>
        </div>
        <div class="crm-table-wrap crm-leads-table-wrap">
            <table class="crm-table crm-leads-table">
                <thead>
                    <tr><th aria-label="Seleccionar"></th><th>Lead</th><th>Origen</th><th>Etapa</th><th>Zona</th><th>Presupuesto</th><th>Asesor</th><th>Último contacto</th><th>Estado</th><th>Acciones</th></tr>
                </thead>
                <tbody>
                    @forelse ($this->leads as $lead)
                        <tr wire:key="lead-row-{{ $lead->id }}">
                            <td><input class="crm-lead-checkbox" type="checkbox" aria-label="Seleccionar {{ $lead->full_name }}"></td>
                            <td>
                                <a class="crm-lead-person" href="{{ route('leads.show', $lead) }}" wire:navigate>
                                    <span class="crm-lead-avatar is-{{ $this->avatarTone($lead->id) }}">{{ Str::initials($lead->full_name, true) }}</span>
                                    <span><strong>{{ $lead->full_name }}</strong><small>{{ $lead->phone }}</small></span>
                                </a>
                            </td>
                            <td><span class="crm-lead-source">{{ $lead->source?->name ?? 'Sin origen' }}</span></td>
                            <td><span class="crm-lead-stage {{ $this->stageClass($lead->pipelineStatus?->slug) }}">{{ $lead->pipelineStatus?->name ?? 'Sin etapa' }}</span></td>
                            <td>{{ $lead->district ?: '-' }}</td>
                            <td class="crm-lead-budget">{{ $lead->budgetDisplay() }}</td>
                            <td><span class="crm-lead-assignee"><i class="bi bi-person-circle" aria-hidden="true"></i>{{ $lead->assignedUser?->name ?? 'Sin asignar' }}</span></td>
                            <td><span class="crm-lead-last-contact"><i class="bi {{ $lead->last_contact_at ? 'bi-telephone' : 'bi-dash-circle' }}" aria-hidden="true"></i>{{ $this->lastContactLabel($lead->last_contact_at) }}</span></td>
                            <td><span class="crm-lead-status"><i class="bi bi-circle-fill" aria-hidden="true"></i> Activo</span></td>
                            <td>
                                <div class="crm-lead-row-actions">
                                    <flux:button size="sm" icon="eye" :href="route('leads.show', $lead)" wire:navigate title="Ver lead" aria-label="Ver lead"></flux:button>
                                    @can('update', $lead)<flux:button size="sm" icon="pencil-square" wire:click="edit({{ $lead->id }})" title="Editar lead" aria-label="Editar lead"></flux:button>@endcan
                                    @can('leads.assign')<flux:button size="sm" icon="user-plus" wire:click="edit({{ $lead->id }})" title="Asignar lead" aria-label="Asignar lead"></flux:button>@endcan
                                    @can('delete', $lead)<flux:button size="sm" icon="archive-box" wire:click="disable({{ $lead->id }})" wire:confirm="¿Desactivar este lead?" title="Desactivar lead" aria-label="Desactivar lead"></flux:button>@endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="10"><div class="crm-empty"><i class="bi bi-search" aria-hidden="true"></i><strong>No hay leads con estos filtros.</strong><span>Prueba limpiando los filtros o cambia de segmento.</span></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <footer class="crm-leads-pagination">
            <span>Mostrando {{ $this->leads->count() }} de {{ number_format($this->leadCount) }} leads</span>
            <div class="crm-leads-pagination-buttons">
                <button type="button" wire:click="goToPage({{ max(1, $page - 1) }})" @disabled($page <= 1) aria-label="Página anterior"><i class="bi bi-chevron-left" aria-hidden="true"></i></button>
                @foreach ($this->pageLinks as $pageLink)
                    <button type="button" class="{{ $page === $pageLink ? 'is-active' : '' }}" wire:click="goToPage({{ $pageLink }})" wire:key="lead-page-{{ $pageLink }}">{{ $pageLink }}</button>
                @endforeach
                <button type="button" wire:click="goToPage({{ min($this->totalPages, $page + 1) }})" @disabled($page >= $this->totalPages) aria-label="Página siguiente"><i class="bi bi-chevron-right" aria-hidden="true"></i></button>
            </div>
        </footer>
    </section>

    <div class="crm-leads-bottom-grid">
        <section class="crm-card crm-leads-list-card">
            <div class="crm-leads-card-heading">
                <div><h2 class="crm-section-title"><i class="bi bi-clock-history" aria-hidden="true"></i> Actividad reciente</h2><p>Últimos movimientos del equipo comercial.</p></div>
                @can('followups.view')<flux:button size="sm" variant="ghost" :href="route('follow-ups.index')" wire:navigate>Ver todas <i class="bi bi-arrow-right" aria-hidden="true"></i></flux:button>@endcan
            </div>
            <div class="crm-leads-activity-list">
                @forelse ($this->recentActivities as $activity)
                    <article class="crm-lead-activity-row" wire:key="lead-activity-{{ $activity->id }}">
                        <span class="crm-lead-activity-icon is-{{ $this->avatarTone($activity->id) }}"><i class="bi {{ $this->activityIcon($activity->type) }}" aria-hidden="true"></i></span>
                        <div><strong>{{ $activity->user?->name ?? 'Sistema' }}</strong><span>{{ $activity->title }}</span><small>{{ $activity->lead?->full_name }} · {{ $activity->created_at?->diffForHumans() }}</small></div>
                    </article>
                @empty
                    <div class="crm-leads-mini-empty">No hay actividad reciente para mostrar.</div>
                @endforelse
            </div>
        </section>

        <section class="crm-card crm-leads-list-card">
            <div class="crm-leads-card-heading">
                <div><h2 class="crm-section-title"><i class="bi bi-bell" aria-hidden="true"></i> Alertas y pendientes</h2><p>Acciones recomendadas según tu operación.</p></div>
                @can('followups.view')<flux:button size="sm" variant="ghost" :href="route('follow-ups.index')" wire:navigate>Ver todas <i class="bi bi-arrow-right" aria-hidden="true"></i></flux:button>@endcan
            </div>
            <div class="crm-leads-alert-list">
                @foreach ($this->alerts as $alert)
                    <article class="crm-lead-alert-row" wire:key="lead-alert-{{ $alert['label'] }}">
                        <span class="crm-lead-alert-icon is-{{ $alert['tone'] }}"><i class="bi {{ $alert['icon'] }}" aria-hidden="true"></i></span>
                        <div><strong>{{ number_format($alert['value']) }} {{ $alert['label'] }}</strong><small>{{ $alert['description'] }}</small></div>
                        <i class="bi bi-chevron-right" aria-hidden="true"></i>
                    </article>
                @endforeach
            </div>
        </section>
    </div>
</section>