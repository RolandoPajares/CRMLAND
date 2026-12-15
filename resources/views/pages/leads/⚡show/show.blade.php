<section class="crm-page">
    <header class="crm-page-header">
        <div>
            <p class="crm-eyebrow">Lead</p>
            <h1 class="crm-module-title">{{ $this->record->full_name }}</h1>
            <p class="crm-module-description">{{ $this->record->phone }}{{ $this->record->email ? ' - '.$this->record->email : '' }}</p>
        </div>
        <div class="crm-actions">
            <flux:button :href="route('leads.index')" icon="arrow-left" wire:navigate>Volver</flux:button>
            <flux:button :href="route('pipeline.index')" icon="chart-bar" variant="primary" wire:navigate>Pipeline</flux:button>
        </div>
    </header>

    <div class="crm-grid crm-grid--stats">
        <article class="crm-card crm-stat"><span>Origen</span><strong class="crm-leads-strong-01">{{ $this->record->source?->name ?? '-' }}</strong></article>
        <article class="crm-card crm-stat"><span>Etapa</span><strong class="crm-leads-strong-01">{{ $this->record->pipelineStatus?->name ?? '-' }}</strong></article>
        <article class="crm-card crm-stat"><span>Asesor</span><strong class="crm-leads-strong-01">{{ $this->record->assignedUser?->name ?? 'Sin asignar' }}</strong></article>
        <article class="crm-card crm-stat"><span>Presupuesto</span><strong class="crm-leads-strong-01">{{ $this->record->budgetDisplay() }}</strong></article>
    </div>

    <div class="xl:grid-cols-[1.2fr_0.8fr] crm-grid">
        <section class="crm-card crm-panel-pad crm-form-stack">
            <div>
                <p class="crm-eyebrow">Datos</p>
                <h2 class="crm-section-title">Informacion comercial</h2>
            </div>
            <div class="crm-form-grid crm-leads-div-03">
                <div><span class="crm-leads-span-02">Distrito</span><strong class="crm-leads-strong-02">{{ $this->record->district ?: '-' }}</strong></div>
                <div><span class="crm-leads-span-02">Tipo buscado</span><strong class="crm-leads-strong-02">{{ $this->record->property_type ?: '-' }}</strong></div>
                <div><span class="crm-leads-span-02">Ingreso</span><strong class="crm-leads-strong-02">{{ $this->record->entered_at?->format('d/m/Y H:i') }}</strong></div>
                <div><span class="crm-leads-span-02">Proximo seguimiento</span><strong class="crm-leads-strong-02">{{ $this->record->next_follow_up_at?->format('d/m/Y H:i') ?? '-' }}</strong></div>
            </div>
            <p class="crm-leads-p-02">{{ $this->record->notes ?: 'Sin notas generales.' }}</p>

            <div class="crm-leads-div-04">
                <p class="crm-eyebrow">Propiedades</p>
                <flux:button icon="plus" wire:click="$set('showPropertyModal', true)">Asociar propiedad</flux:button>
                <div class="md:grid-cols-2 crm-leads-div-06">
                    @forelse ($this->record->properties as $property)
                        <article class="crm-inset-card">
                            <a class="crm-link" href="{{ route('properties.show', $property) }}" wire:navigate>{{ $property->title }}</a>
                            <p class="crm-module-description">{{ $property->district }} - {{ $property->priceDisplay() }}</p>
                            <span class="crm-badge crm-badge--info">{{ $property->pivot->relation_type }}</span>
                        </article>
                    @empty
                        <div class="crm-empty md:col-span-2">Sin propiedades asociadas.</div>
                    @endforelse
                </div>
            </div>
        </section>

        <aside class="crm-form-stack">
            <section class="crm-card crm-panel-pad">
                <p class="crm-eyebrow">Notas</p>
                <flux:button icon="plus" wire:click="$set('showNoteModal', true)">Nueva nota</flux:button>
                <div class="crm-leads-div-07">
                    @forelse ($this->record->notes->sortByDesc('created_at') as $noteItem)
                        <article class="crm-leads-article-02">
                            <p>{{ $noteItem->content }}</p>
                            <span class="crm-muted-caption">{{ $noteItem->user?->name }} - {{ $noteItem->created_at?->format('d/m/Y H:i') }}</span>
                        </article>
                    @empty
                        <div class="crm-empty">Sin notas.</div>
                    @endforelse
                </div>
            </section>

            <section class="crm-card crm-panel-pad">
                <p class="crm-eyebrow">Seguimientos</p>
                <flux:button icon="plus" wire:click="$set('showFollowUpModal', true)">Programar seguimiento</flux:button>
                <div class="crm-leads-div-07">
                    @forelse ($this->record->followUps->sortBy('scheduled_at') as $item)
                        <article class="crm-leads-article-02">
                            <div class="crm-leads-div-09">
                                <div><strong>{{ $item->type }}</strong><p>{{ $item->scheduled_at?->format('d/m/Y H:i') }}</p></div>
                                <span class="crm-badge {{ $item->status === 'COMPLETED' ? 'crm-badge--success' : 'crm-badge--warning' }}">{{ $item->statusLabel() }}</span>
                            </div>
                            @if ($item->note)<p class="crm-leads-p-03">{{ $item->note }}</p>@endif
                            @if ($item->status === 'PENDING')
                                <flux:button size="sm" class="crm-leads-flux-button-01" wire:click="completeFollowUp({{ $item->id }})">Completar</flux:button>
                            @endif
                        </article>
                    @empty
                        <div class="crm-empty">Sin seguimientos.</div>
                    @endforelse
                </div>
            </section>
        </aside>
    </div>

    @if ($showPropertyModal)
        <div class="crm-form-modal-layer" wire:key="lead-property-modal" wire:keydown.escape="$set('showPropertyModal', false)" tabindex="-1">
            <button type="button" class="crm-form-modal-backdrop" wire:click="$set('showPropertyModal', false)" aria-label="Cerrar formulario"></button>
            <section class="crm-card crm-form-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="lead-property-modal-title">
                <div class="crm-form-modal-header"><div><p class="crm-eyebrow">Relacion comercial</p><h2 id="lead-property-modal-title" class="crm-section-title">Asociar propiedad</h2></div><flux:button variant="ghost" icon="x-mark" wire:click="$set('showPropertyModal', false)" aria-label="Cerrar" /></div>
                <form wire:submit="attachProperty" class="crm-form-stack">
                    <flux:select wire:model="propertyId" label="Propiedad" required><option value="">Seleccionar</option>@foreach ($this->propertyOptions as $property)<option value="{{ $property->id }}">{{ $property->code }} - {{ $property->title }}</option>@endforeach</flux:select>
                    <flux:select wire:model="relationType" label="Relacion"><option value="INTERESTED">Interesado</option><option value="SUGGESTED">Sugerida</option><option value="VISITED">Visitada</option><option value="NEGOTIATING">Negociando</option><option value="REJECTED">Rechazada</option></flux:select>
                    <div class="crm-form-actions"><flux:button type="button" wire:click="$set('showPropertyModal', false)">Cancelar</flux:button><flux:button type="submit" variant="primary">Asociar</flux:button></div>
                </form>
            </section>
        </div>
    @endif

    @if ($showNoteModal)
        <div class="crm-form-modal-layer" wire:key="lead-note-modal" wire:keydown.escape="$set('showNoteModal', false)" tabindex="-1">
            <button type="button" class="crm-form-modal-backdrop" wire:click="$set('showNoteModal', false)" aria-label="Cerrar formulario"></button>
            <section class="crm-card crm-form-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="lead-note-modal-title">
                <div class="crm-form-modal-header"><div><p class="crm-eyebrow">Registro</p><h2 id="lead-note-modal-title" class="crm-section-title">Nueva nota</h2></div><flux:button variant="ghost" icon="x-mark" wire:click="$set('showNoteModal', false)" aria-label="Cerrar" /></div>
                <form wire:submit="addNote" class="crm-form-stack"><flux:textarea wire:model="note" label="Nota" required /><div class="crm-form-actions"><flux:button type="button" wire:click="$set('showNoteModal', false)">Cancelar</flux:button><flux:button type="submit" variant="primary">Agregar nota</flux:button></div></form>
            </section>
        </div>
    @endif

    @if ($showFollowUpModal)
        <div class="crm-form-modal-layer" wire:key="lead-follow-up-modal" wire:keydown.escape="$set('showFollowUpModal', false)" tabindex="-1">
            <button type="button" class="crm-form-modal-backdrop" wire:click="$set('showFollowUpModal', false)" aria-label="Cerrar formulario"></button>
            <section class="crm-card crm-form-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="lead-follow-up-modal-title">
                <div class="crm-form-modal-header"><div><p class="crm-eyebrow">Agenda</p><h2 id="lead-follow-up-modal-title" class="crm-section-title">Programar seguimiento</h2></div><flux:button variant="ghost" icon="x-mark" wire:click="$set('showFollowUpModal', false)" aria-label="Cerrar" /></div>
                <form wire:submit="createFollowUp" class="crm-form-stack"><div class="md:grid-cols-2 crm-leads-div-08"><flux:select wire:model="followUp.type" label="Tipo">@foreach (App\Enums\FollowUpType::cases() as $case)<option value="{{ $case->value }}">{{ $case->label() }}</option>@endforeach</flux:select><flux:select wire:model="followUp.priority" label="Prioridad">@foreach (App\Enums\FollowUpPriority::cases() as $case)<option value="{{ $case->value }}">{{ $case->label() }}</option>@endforeach</flux:select></div><flux:input wire:model="followUp.scheduled_at" label="Fecha" type="datetime-local" required /><flux:textarea wire:model="followUp.note" label="Nota" /><div class="crm-form-actions"><flux:button type="button" wire:click="$set('showFollowUpModal', false)">Cancelar</flux:button><flux:button type="submit" variant="primary">Programar</flux:button></div></form>
            </section>
        </div>
    @endif
</section>