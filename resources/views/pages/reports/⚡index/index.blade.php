@php
    use App\Enums\ReportType;
@endphp

<section class="crm-page crm-reports-page">
    <header class="crm-page-header">
        <div>
            <p class="crm-eyebrow">Gestion</p>
            <h1 class="crm-module-title">Reportes</h1>
            <p class="crm-module-description">Indicadores comerciales con aislamiento por rol y equipo.</p>
        </div>
        <div class="crm-actions">
            <flux:button icon="adjustments-horizontal" variant="primary" wire:click="toggleReportBuilder">
                {{ $showReportBuilder ? 'Volver al resumen' : 'Generar reporte' }}
            </flux:button>
        </div>
    </header>


    @if ($errors->hasAny(['from', 'to']))
        <div class="crm-empty" role="status">
            Revisa las fechas para consultar y exportar los reportes.
            @error('from') <span>{{ $message }}</span> @enderror
            @error('to') <span>{{ $message }}</span> @enderror
        </div>
    @else
        @if (! $reportReady && ! $showReportBuilder)
            @php
                $dashboard = $this->dashboardStats;
                $roleCopy = $this->reportRoleCopy();
                $maxSalesAmount = max(1, (float) ($this->salesEvolution->max('amount') ?? 0));
                $maxPipeline = max(1, (int) ($this->pipeline->max('count') ?? 0));
                $sourceTotal = max(1, $this->sources->sum('count'));
            @endphp

            <section class="crm-card crm-report-overview">
                <div class="crm-report-overview__header">
                    <div>
                        <p class="crm-eyebrow">{{ $roleCopy['scope'] }}</p>
                        <h2 class="crm-section-title">{{ $roleCopy['title'] }}</h2>
                        <p class="crm-module-description">{{ $roleCopy['description'] }}</p>
                    </div>
                    <div class="crm-report-period-badge">Periodo: {{ \Carbon\CarbonImmutable::parse($from)->format('d/m/Y') }} - {{ \Carbon\CarbonImmutable::parse($to)->format('d/m/Y') }}</div>
                </div>

                <div class="crm-report-metric-grid">
                    <article class="crm-report-metric-card crm-report-metric-card--blue"><span class="crm-report-metric-icon"><i class="bi bi-people"></i></span><p>Leads nuevos</p><strong>{{ number_format($dashboard['leads']) }}</strong><small class="{{ $dashboard['changes']['leads'] >= 0 ? 'is-positive' : 'is-negative' }}">{{ $dashboard['changes']['leads'] >= 0 ? '↗ +' : '↘ ' }}{{ number_format(abs($dashboard['changes']['leads']), 1) }}% <em>vs. periodo anterior</em></small></article>
                    <article class="crm-report-metric-card crm-report-metric-card--amber"><span class="crm-report-metric-icon"><i class="bi bi-calendar-check"></i></span><p>Reservas activas</p><strong>{{ number_format($dashboard['reservations']) }}</strong><small class="{{ $dashboard['changes']['reservations'] >= 0 ? 'is-positive' : 'is-negative' }}">{{ $dashboard['changes']['reservations'] >= 0 ? '↗ +' : '↘ ' }}{{ number_format(abs($dashboard['changes']['reservations']), 1) }}% <em>vs. periodo anterior</em></small></article>
                    <article class="crm-report-metric-card crm-report-metric-card--green"><span class="crm-report-metric-icon"><i class="bi bi-house-check"></i></span><p>Ventas cerradas</p><strong>{{ number_format($dashboard['sales']) }}</strong><small class="{{ $dashboard['changes']['sales'] >= 0 ? 'is-positive' : 'is-negative' }}">{{ $dashboard['changes']['sales'] >= 0 ? '↗ +' : '↘ ' }}{{ number_format(abs($dashboard['changes']['sales']), 1) }}% <em>vs. periodo anterior</em></small></article>
                    <article class="crm-report-metric-card crm-report-metric-card--violet"><span class="crm-report-metric-icon"><i class="bi bi-currency-dollar"></i></span><p>Monto vendido</p><strong>S/ {{ number_format($dashboard['sales_amount'], 0) }}</strong><small class="{{ $dashboard['changes']['sales_amount'] >= 0 ? 'is-positive' : 'is-negative' }}">{{ $dashboard['changes']['sales_amount'] >= 0 ? '↗ +' : '↘ ' }}{{ number_format(abs($dashboard['changes']['sales_amount']), 1) }}% <em>vs. periodo anterior</em></small></article>
                    <article class="crm-report-metric-card crm-report-metric-card--red"><span class="crm-report-metric-icon"><i class="bi bi-bar-chart-line"></i></span><p>Conversion</p><strong>{{ number_format($dashboard['conversion'], 1) }}%</strong><small class="{{ $dashboard['changes']['conversion'] >= 0 ? 'is-positive' : 'is-negative' }}">{{ $dashboard['changes']['conversion'] >= 0 ? '↗ +' : '↘ ' }}{{ number_format(abs($dashboard['changes']['conversion']), 1) }}% <em>vs. periodo anterior</em></small></article>
                    <article class="crm-report-metric-card crm-report-metric-card--cyan"><span class="crm-report-metric-icon"><i class="bi bi-percent"></i></span><p>Comisiones generadas</p><strong>S/ {{ number_format($dashboard['commissions'], 0) }}</strong><small class="{{ $dashboard['changes']['commissions'] >= 0 ? 'is-positive' : 'is-negative' }}">{{ $dashboard['changes']['commissions'] >= 0 ? '↗ +' : '↘ ' }}{{ number_format(abs($dashboard['changes']['commissions']), 1) }}% <em>vs. periodo anterior</em></small></article>
                </div>
            </section>


            <div class="crm-report-dashboard-grid">
                <section class="crm-card crm-report-chart-card">
                    <div class="crm-report-card-heading"><div><p class="crm-eyebrow">Evolucion de ventas</p><h2 class="crm-section-title">Monto vendido y cierres</h2><p class="crm-module-description">Comportamiento del periodo seleccionado.</p></div><flux:select wire:model.live="groupBy" label="Ver por"><option value="daily">Diario</option><option value="weekly">Semanal</option><option value="monthly">Mensual</option></flux:select></div>
                    <div class="crm-report-bars" aria-label="Evolucion de ventas">
                        @forelse ($this->salesEvolution as $point)
                            <div class="crm-report-bar-column" wire:key="sales-evolution-{{ $point['label'] }}"><div class="crm-report-bar-value">S/ {{ number_format($point['amount'], 0) }}</div><div class="crm-report-bar-track"><div class="crm-report-bar" style="height: {{ max(8, ($point['amount'] / $maxSalesAmount) * 100) }}%"></div></div><strong>{{ $point['sales'] }}</strong><span>{{ $point['label'] }}</span></div>
                        @empty
                            <div class="crm-empty">No hay ventas para el periodo seleccionado.</div>
                        @endforelse
                    </div>
                    <div class="crm-report-chart-legend"><span><i class="is-blue"></i>Monto vendido (S/)</span><span><i class="is-green"></i>Ventas cerradas</span></div>
                </section>

                <section class="crm-card crm-report-funnel-card">
                    <div class="crm-report-card-heading"><div><p class="crm-eyebrow">Embudo comercial</p><h2 class="crm-section-title">Leads por etapa</h2><p class="crm-module-description">Distribucion de leads dentro del proceso.</p></div><x-report-export-buttons :report="ReportType::Pipeline" /></div>
                    <div class="crm-report-funnel-list">
                        @forelse ($this->pipeline as $item)
                            <div class="crm-report-funnel-row" wire:key="dashboard-pipeline-{{ $item['name'] }}"><span>{{ $item['name'] }}</span><div class="crm-report-funnel-track"><div style="width: {{ min(100, ($item['count'] / $maxPipeline) * 100) }}%; background: {{ $item['color'] ?: '#008cff' }}"></div></div><strong>{{ $item['count'] }}</strong><small>{{ $dashboard['leads'] > 0 ? number_format(($item['count'] / $dashboard['leads']) * 100, 0) : 0 }}%</small></div>
                        @empty
                            <div class="crm-empty">Sin etapas configuradas.</div>
                        @endforelse
                    </div>
                </section>
            </div>

            <div class="crm-report-lower-grid">
                <section class="crm-card crm-report-channel-card"><div class="crm-report-card-heading"><div><p class="crm-eyebrow">Origen de leads</p><h2 class="crm-section-title">Leads por canal</h2></div><x-report-export-buttons :report="ReportType::Sources" /></div><div class="crm-report-channel-total"><strong>{{ number_format($dashboard['leads']) }}</strong><span>Leads totales</span></div><div class="crm-report-channel-list">@forelse ($this->sources as $index => $source)<div class="crm-report-channel-row" wire:key="dashboard-source-{{ $source['name'] }}"><span><i class="crm-report-channel-dot crm-report-channel-dot--{{ $index % 5 }}"></i>{{ $source['name'] }}</span><strong>{{ $source['count'] }}</strong><small>{{ number_format(($source['count'] / $sourceTotal) * 100, 0) }}%</small></div>@empty<div class="crm-empty">Sin datos por origen.</div>@endforelse</div></section>

                <section class="crm-card crm-report-performance-card"><div class="crm-report-card-heading"><div><p class="crm-eyebrow">Rendimiento {{ Auth::user()->isAsesor() ? 'personal' : 'por asesor' }}</p><h2 class="crm-section-title">{{ Auth::user()->isAsesor() ? 'Mi rendimiento' : 'Rendimiento del equipo' }}</h2><p class="crm-module-description">Desempeño comercial del periodo.</p></div><span class="crm-report-scope-badge">Periodo seleccionado</span></div><div class="crm-report-advisor-search"><flux:input wire:model.live.debounce.300ms="advisorSearch" icon="magnifying-glass" placeholder="Buscar asesor..." /></div><div class="crm-table-wrap"><table class="crm-table crm-report-performance-table"><thead><tr><th>#</th><th>Asesor</th><th>Ventas</th><th>Monto vendido</th><th>Conversion</th></tr></thead><tbody>@forelse ($this->advisorPerformance as $index => $advisor)<tr wire:key="dashboard-advisor-{{ $advisor['id'] }}"><td>{{ $index + 1 }}</td><td><span class="crm-report-advisor-cell"><i>{{ $advisor['initials'] }}</i>{{ $advisor['name'] }}</span></td><td>{{ $advisor['sales'] }}</td><td>S/ {{ number_format($advisor['sales_amount'], 0) }}</td><td><span class="crm-report-progress-value">{{ number_format($advisor['conversion'], 1) }}%</span><span class="crm-report-mini-progress"><i style="width: {{ min(100, $advisor['conversion']) }}%"></i></span></td></tr>@empty<tr><td colspan="5"><div class="crm-empty">Sin asesores para el periodo.</div></td></tr>@endforelse</tbody></table></div></section>
            </div>

            <section class="crm-card crm-report-detail-card"><div class="crm-report-card-heading"><div><p class="crm-eyebrow">Detalle de rendimiento</p><h2 class="crm-section-title">Actividad individual por asesor</h2><p class="crm-module-description">Leads, reservas, ventas y comisiones generadas.</p></div><span class="crm-report-scope-badge">{{ $roleCopy['scope'] }}</span></div><div class="crm-table-wrap"><table class="crm-table crm-report-detail-performance-table"><thead><tr><th>Asesor</th><th>Leads</th><th>Reservas</th><th>Ventas</th><th>Conversion</th><th>Comision</th><th>Estado</th></tr></thead><tbody>@forelse ($this->advisorPerformance as $advisor)<tr wire:key="dashboard-advisor-detail-{{ $advisor['id'] }}"><td><span class="crm-report-advisor-cell"><i>{{ $advisor['initials'] }}</i>{{ $advisor['name'] }}</span></td><td>{{ $advisor['leads'] }}</td><td>{{ $advisor['reservations'] }}</td><td>{{ $advisor['sales'] }}</td><td>{{ number_format($advisor['conversion'], 1) }}%</td><td>S/ {{ number_format($advisor['commission'], 0) }}</td><td><span class="crm-badge crm-badge--success">Activo</span></td></tr>@empty<tr><td colspan="7"><div class="crm-empty">Sin actividad para el periodo.</div></td></tr>@endforelse</tbody></table></div></section>
        @elseif ($showReportBuilder)
            <div class="crm-report-modal" role="presentation">
                <button type="button" class="crm-report-modal__backdrop" wire:click="closeReportBuilder" aria-label="Cerrar constructor de reportes"></button>
                <section class="crm-card crm-report-workspace" role="dialog" aria-modal="true" aria-labelledby="report-builder-title">
                <div class="crm-report-workspace__header">
                    <div>
                        <p class="crm-eyebrow">Generar reporte</p>
                        <h2 class="crm-section-title">Constructor y resultado del reporte</h2>
                        <p class="crm-module-description">Configura el intervalo, genera el reporte y revisa sus resultados en esta misma interfaz.</p>
                    </div>
                    <flux:button icon="arrow-left" wire:click="showDashboard">Volver al resumen</flux:button>
                </div>

                <section class="crm-card crm-panel-pad crm-report-builder crm-report-builder--full">
                    <div class="crm-section-heading">
                        <div>
                            <p class="crm-eyebrow">Constructor de reportes</p>
                            <h2 id="report-builder-title" class="crm-section-title">Selecciona que quieres analizar</h2>
                            <p class="crm-module-description">Filtra el periodo, el tipo de reporte y la frecuencia del calendario.</p>
                        </div>
                        <flux:button icon="x-mark" wire:click="closeReportBuilder">Cerrar</flux:button>
                    </div>

                    <form wire:submit="generateReport" class="crm-form-stack">
                        <div class="crm-form-grid">
                            <flux:select wire:model.live="reportType" label="Tipo de reporte" required>
                                @foreach (ReportType::cases() as $type)
                                    <option value="{{ $type->value }}">{{ $type->label() }}</option>
                                @endforeach
                            </flux:select>
                            <flux:select wire:model.live="groupBy" label="Ver por" required>
                                <option value="daily">Diario</option>
                                <option value="weekly">Semanal</option>
                                <option value="monthly">Mensual</option>
                            </flux:select>
                            <flux:input wire:model.live="from" type="date" label="Fecha inicial" required />
                            <flux:input wire:model.live="to" type="date" label="Fecha final" required />
                        </div>

                        <p class="crm-report-range-help">Puedes elegir un intervalo personalizado desde un solo dia hasta varios meses, anos o todo el historico.</p>

                        <div class="crm-report-period-actions" aria-label="Intervalos rapidos">
                            <span class="crm-report-period-label">Intervalo rapido:</span>
                            <flux:button type="button" size="sm" wire:click="setPeriod('today')">Hoy</flux:button>
                            <flux:button type="button" size="sm" wire:click="setPeriod('week')">Esta semana</flux:button>
                            <flux:button type="button" size="sm" wire:click="setPeriod('month')">Este mes</flux:button>
                            <flux:button type="button" size="sm" wire:click="setPeriod('quarter')">Ultimos 3 meses</flux:button>
                            <flux:button type="button" size="sm" wire:click="setPeriod('semester')">Ultimos 6 meses</flux:button>
                            <flux:button type="button" size="sm" wire:click="setPeriod('year')">Este ano</flux:button>
                            <flux:button type="button" size="sm" wire:click="setPeriod('all')">Todo el historico</flux:button>
                        </div>

                        <div class="crm-form-actions">
                            <flux:button type="button" wire:click="closeReportBuilder">Cancelar</flux:button>
                            <flux:button class="crm-report-builder__submit" type="submit" variant="primary" icon="play">Generar reporte</flux:button>
                        </div>
                    </form>
                </section>
            @if ($reportReady)
            <section class="crm-card crm-panel-pad crm-report-result">
                <div class="crm-section-heading">
                    <div>
                        <p class="crm-eyebrow">Reporte generado</p>
                        <h2 class="crm-section-title">{{ $this->selectedReport->label() }}</h2>
                        <p class="crm-module-description">{{ $from }} al {{ $to }} · Vista {{ $groupBy === 'daily' ? 'diaria' : ($groupBy === 'weekly' ? 'semanal' : 'mensual') }}</p>
                    </div>
                    <div class="crm-actions">
                        <flux:button icon="arrow-left" wire:click="showDashboard">Ver resumen</flux:button>
                        <x-report-export-buttons :report="$this->selectedReport" />
                    </div>
                </div>

                <div class="crm-report-timeline-wrap">
                    <div class="crm-report-timeline-heading">
                        <div>
                            <p class="crm-eyebrow">Calendario de actividad</p>
                            <h3 class="crm-propiedades-form-section-title">Evolucion del periodo</h3>
                        </div>
                        <span class="crm-report-timeline-caption">Ventas, propiedades, comisiones y actividad comercial</span>
                    </div>
                    <div class="crm-report-timeline">
                        @forelse ($this->timeline as $period)
                            @php($periodTotal = $period['leads'] + $period['properties'] + $period['sales'] + $period['sold_properties'] + $period['followups'])
                            <article class="crm-report-timeline-row" wire:key="report-period-{{ $period['label'] }}">
                                <div class="crm-report-timeline-period">
                                    <strong>{{ $period['label'] }}</strong>
                                    <span>{{ $periodTotal }} actividades</span>
                                </div>
                                <div class="crm-report-timeline-metrics">
                                    <span><b>{{ $period['leads'] }}</b> Leads</span>
                                    <span><b>{{ $period['properties'] }}</b> Propiedades</span>
                                    <span><b>{{ $period['sales'] }}</b> Ventas</span>
                                    <span><b>{{ $period['sold_properties'] }}</b> Vendidas</span>
                                    <span><b>S/ {{ number_format($period['commissions'], 2) }}</b> Comisiones</span>
                                    <span><b>{{ $period['followups'] }}</b> Seguimientos</span>
                                </div>
                            </article>
                        @empty
                            <div class="crm-empty">No hay actividad para el periodo seleccionado.</div>
                        @endforelse
                    </div>
                </div>

                <div class="crm-report-detail-table">
                    <div class="crm-report-timeline-heading">
                        <div>
                            <p class="crm-eyebrow">Detalle</p>
                            <h3 class="crm-propiedades-form-section-title">Registros del reporte</h3>
                        </div>
                        <span class="crm-report-timeline-caption">{{ count($this->reportRows) }} registros encontrados</span>
                    </div>
                    <div class="crm-table-wrap">
                        <table class="crm-table">
                            <thead>
                                <tr>
                                    @foreach ($this->selectedReport->headings() as $heading)
                                        <th>{{ $heading }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($this->reportRows as $row)
                                    <tr wire:key="report-row-{{ md5(serialize($row)) }}">
                                        @foreach ($row as $value)
                                            <td>{{ is_float($value) ? number_format($value, 2) : $value }}</td>
                                        @endforeach
                                    </tr>
                                @empty
                                    <tr><td colspan="{{ count($this->selectedReport->headings()) }}"><div class="crm-empty">No hay registros para el periodo seleccionado.</div></td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
        @endif
        </section>
                </section>
            </div>
    @endif
    @endif
</section>
