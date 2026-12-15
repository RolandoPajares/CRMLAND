<section class="crm-page">
    <header class="crm-page-header">
        <div>
            <p class="crm-eyebrow">Operaciones</p>
            <h1 class="crm-module-title"><i class="bi bi-wallet2" aria-hidden="true"></i> Comisiones</h1>
            <p class="crm-module-description">Control de comisiones pendientes, aprobadas y pagadas.</p>
        </div>
        <div class="crm-actions">
            <flux:select wire:model.live="status" label="Estado">
                <option value="">Todas</option>
                @foreach (CommissionStatus::cases() as $case)
                    <option value="{{ $case->value }}">{{ $case->label() }}</option>
                @endforeach
            </flux:select>
        </div>
    </header>

    <div class="crm-grid crm-grid--stats">
        <article class="crm-card crm-stat"><span><i class="bi bi-hourglass-split" aria-hidden="true"></i> Pendientes</span><strong>S/ {{ number_format((float) $this->totals['pending'], 2) }}</strong></article>
        <article class="crm-card crm-stat"><span><i class="bi bi-check-circle" aria-hidden="true"></i> Aprobadas</span><strong>S/ {{ number_format((float) $this->totals['approved'], 2) }}</strong></article>
        <article class="crm-card crm-stat"><span><i class="bi bi-cash-stack" aria-hidden="true"></i> Pagadas</span><strong>S/ {{ number_format((float) $this->totals['paid'], 2) }}</strong></article>
    </div>

    <section class="crm-card crm-panel-pad">
        <div class="crm-table-wrap">
            <table class="crm-table">
                <thead><tr><th>Venta</th><th>Asesor</th><th>%</th><th>Monto</th><th>Estado</th><th>Fechas</th><th>Acciones</th></tr></thead>
                <tbody>
                    @forelse ($this->commissions as $commission)
                        <tr wire:key="commission-{{ $commission->id }}">
                            <td>
                                {{ $commission->sale?->lead?->full_name ?? 'Venta #'.$commission->sale_id }}<br>
                                <span class="crm-muted-caption">{{ $commission->sale?->property?->title ?? 'Sin propiedad' }}</span>
                            </td>
                            <td>{{ $commission->advisor?->name ?? '-' }}</td>
                            <td>{{ number_format((float) $commission->percentage, 3) }}%</td>
                            <td>{{ $commission->amountDisplay() }}</td>
                            <td><span class="crm-badge {{ $commission->status === 'PAID' ? 'crm-badge--success' : ($commission->status === 'CANCELLED' ? 'crm-badge--danger' : 'crm-badge--warning') }}">{{ $commission->statusLabel() }}</span></td>
                            <td>
                                <span class="crm-comisiones-span-02">Aprobada: {{ $commission->approved_at?->format('d/m/Y') ?? '-' }}</span>
                                <span class="crm-comisiones-span-02">Pagada: {{ $commission->paid_at?->format('d/m/Y') ?? '-' }}</span>
                            </td>
                            <td>
                                <div class="crm-actions">
                                    @if ($commission->status === CommissionStatus::Pending->value)
                                        <flux:button size="sm" icon="check" wire:click="approve({{ $commission->id }})">Aprobar</flux:button>
                                    @endif
                                    @if ($commission->status === CommissionStatus::Approved->value)
                                        <flux:button size="sm" icon="banknotes" wire:click="pay({{ $commission->id }})">Pagar</flux:button>
                                    @endif
                                    @if ($commission->status !== CommissionStatus::Cancelled->value && $commission->status !== CommissionStatus::Paid->value)
                                        <flux:button size="sm" icon="x-mark" wire:click="cancel({{ $commission->id }})" wire:confirm="Cancelar esta comision?">Cancelar</flux:button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7"><div class="crm-empty"><i class="bi bi-wallet2" aria-hidden="true"></i><span>No hay comisiones registradas.</span></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</section>