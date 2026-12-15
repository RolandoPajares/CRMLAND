<section class="crm-page">
    <header class="crm-page-header">
        <div>
            <p class="crm-eyebrow">{{ $this->record->code }}</p>
            <h1 class="crm-module-title">{{ $this->record->title }}</h1>
            <p class="crm-module-description">{{ $this->record->district }} - {{ $this->record->operationLabel() }}</p>
        </div>
        <div class="crm-actions">
            <flux:button :href="route('properties.index')" icon="arrow-left" wire:navigate>Volver</flux:button>
            <flux:button icon="arrow-path" wire:click="$refresh">Actualizar</flux:button>
        </div>
    </header>

    <div class="crm-grid crm-grid--stats">
        <article class="crm-card crm-stat"><span>Precio</span><strong class="crm-propiedades-strong-02">{{ $this->record->priceDisplay() }}</strong></article>
        <article class="crm-card crm-stat"><span>Estado</span><strong class="crm-propiedades-strong-02">{{ $this->record->statusLabel() }}</strong></article>
        <article class="crm-card crm-stat"><span>Area</span><strong class="crm-propiedades-strong-02">{{ $this->record->area_m2 }} m2</strong></article>
        <article class="crm-card crm-stat"><span>Asesor</span><strong class="crm-propiedades-strong-02">{{ $this->record->assignedUser?->name ?? 'Sin asignar' }}</strong></article>
    </div>

    <div class="xl:grid-cols-[1.15fr_0.85fr] crm-grid">
        <section class="crm-card crm-panel-pad crm-form-stack">
            <div>
                <p class="crm-eyebrow">Galeria</p>
                <h2 class="crm-section-title">Imagenes de la propiedad</h2>
            </div>

            <div class="md:grid-cols-2 crm-propiedades-div-09">
                @forelse ($this->record->images as $image)
                    <article class="crm-propiedades-article-01" wire:key="image-{{ $image->id }}">
                        <img class="crm-propiedades-img-03" src="{{ Storage::url($image->storage_key) }}" alt="{{ $image->file_name }}">
                        <div class="crm-propiedades-div-10">
                            <div>
                                <span class="crm-badge {{ $image->is_primary ? 'crm-badge--success' : '' }}">{{ $image->is_primary ? 'Principal' : 'Galeria' }}</span>
                                <span class="crm-propiedades-image-meta">{{ $image->width && $image->height ? $image->width.' x '.$image->height.' px' : 'Dimensiones no disponibles' }}</span>
                            </div>
                            <div class="crm-actions">
                                @if (! $image->is_primary)
                                    <flux:button size="sm" wire:click="setPrimary({{ $image->id }})">Principal</flux:button>
                                @endif
                                <flux:button size="sm" icon="trash" wire:click="deleteImage({{ $image->id }})" wire:confirm="Eliminar esta imagen?">Eliminar</flux:button>
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="crm-empty md:col-span-2">Sin imagenes cargadas.</div>
                @endforelse
            </div>

            <flux:button icon="arrow-up-tray" wire:click="$set('showImageModal', true)">Subir imágenes</flux:button>
        </section>

        @if ($showImageModal)
            <div class="crm-form-modal-layer" wire:key="property-image-modal" wire:keydown.escape="$set('showImageModal', false)" tabindex="-1">
                <button type="button" class="crm-form-modal-backdrop" wire:click="$set('showImageModal', false)" aria-label="Cerrar formulario"></button>
                <section class="crm-card crm-form-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="property-image-modal-title">
                    <div class="crm-form-modal-header"><div><p class="crm-eyebrow">Galería</p><h2 id="property-image-modal-title" class="crm-section-title">Subir imágenes</h2></div><flux:button variant="ghost" icon="x-mark" wire:click="$set('showImageModal', false)" aria-label="Cerrar" /></div>
                    <form wire:submit="uploadImages" class="crm-form-stack"><flux:input wire:model="photos" type="file" label="Imágenes" multiple /><div class="crm-form-actions"><flux:button type="button" wire:click="$set('showImageModal', false)">Cancelar</flux:button><flux:button type="submit" variant="primary" icon="arrow-up-tray">Subir</flux:button></div></form>
                </section>
            </div>
        @endif

        <aside class="crm-form-stack">
            <section class="crm-card crm-panel-pad crm-form-stack">
                <div>
                    <p class="crm-eyebrow">Datos</p>
                    <h2 class="crm-section-title">Informacion comercial</h2>
                </div>
                <div class="crm-form-grid crm-propiedades-div-12">
                    <div><span class="crm-propiedades-span-01">Tipo</span><strong class="crm-propiedades-strong-03">{{ $this->record->type?->name }}</strong></div>
                    <div><span class="crm-propiedades-span-01">Direccion</span><strong class="crm-propiedades-strong-03">{{ $this->record->address }}</strong></div>
                    <div><span class="crm-propiedades-span-01">Dormitorios</span><strong class="crm-propiedades-strong-03">{{ $this->record->bedrooms ?? '-' }}</strong></div>
                    <div><span class="crm-propiedades-span-01">Banos</span><strong class="crm-propiedades-strong-03">{{ $this->record->bathrooms ?? '-' }}</strong></div>
                    <div><span class="crm-propiedades-span-01">Cocheras</span><strong class="crm-propiedades-strong-03">{{ $this->record->parking_spaces ?? '-' }}</strong></div>
                    <div><span class="crm-propiedades-span-01">Propietario</span><strong class="crm-propiedades-strong-03">{{ $this->record->owner_name ?: '-' }}</strong></div>
                </div>
                <p class="crm-propiedades-p-02">{{ $this->record->description ?: 'Sin descripcion registrada.' }}</p>
            </section>

            <section class="crm-card crm-panel-pad">
                <p class="crm-eyebrow">Leads asociados</p>
                <flux:button icon="plus" wire:click="$set('showLeadModal', true)">Asociar lead</flux:button>
                @if ($showLeadModal)
                    <div class="crm-form-modal-layer" wire:key="property-lead-modal" wire:keydown.escape="$set('showLeadModal', false)" tabindex="-1">
                        <button type="button" class="crm-form-modal-backdrop" wire:click="$set('showLeadModal', false)" aria-label="Cerrar formulario"></button>
                        <section class="crm-card crm-form-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="property-lead-modal-title">
                            <div class="crm-form-modal-header"><div><p class="crm-eyebrow">Relación comercial</p><h2 id="property-lead-modal-title" class="crm-section-title">Asociar lead</h2></div><flux:button variant="ghost" icon="x-mark" wire:click="$set('showLeadModal', false)" aria-label="Cerrar" /></div>
                            <form wire:submit="attachLead" class="crm-form-stack"><flux:select wire:model="leadId" label="Lead" required><option value="">Seleccionar</option>@foreach ($this->leadOptions as $lead)<option value="{{ $lead->id }}">{{ $lead->full_name }} - {{ $lead->phone }}</option>@endforeach</flux:select><flux:select wire:model="relationType" label="Relación"><option value="INTERESTED">Interesado</option><option value="SUGGESTED">Sugerida</option><option value="VISITED">Visitada</option><option value="NEGOTIATING">Negociando</option><option value="REJECTED">Rechazada</option></flux:select><div class="crm-form-actions"><flux:button type="button" wire:click="$set('showLeadModal', false)">Cancelar</flux:button><flux:button type="submit" variant="primary">Asociar</flux:button></div></form>
                        </section>
                    </div>
                @endif
                <div class="crm-propiedades-div-14">
                    @forelse ($this->record->leads as $lead)
                        <article class="crm-inset-card" wire:key="property-lead-{{ $lead->id }}">
                            <a class="crm-link" href="{{ route('leads.show', $lead) }}" wire:navigate>{{ $lead->full_name }}</a>
                            <p class="crm-module-description">{{ $lead->phone }} - {{ $lead->assignedUser?->name ?? 'Sin asesor' }}</p>
                            <span class="crm-badge crm-badge--info">{{ $lead->pivot->relation_type }}</span>
                        </article>
                    @empty
                        <div class="crm-empty">Sin leads asociados.</div>
                    @endforelse
                </div>
            </section>
        </aside>
    </div>

    <section class="crm-card crm-panel-pad">
        <div class="crm-propiedades-div-15">
            <div>
                <p class="crm-eyebrow">Proyecto</p>
                <h2 class="crm-section-title">Unidades</h2>
            </div>
            <flux:button icon="plus" wire:click="toggleUnitForm">Nueva unidad</flux:button>
        </div>

        @if ($showUnitForm)
            <div class="crm-form-modal-layer" wire:key="property-unit-modal" wire:keydown.escape="$set('showUnitForm', false)" tabindex="-1">
                <button type="button" class="crm-form-modal-backdrop" wire:click="$set('showUnitForm', false)" aria-label="Cerrar formulario"></button>
                <section class="crm-card crm-form-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="property-unit-modal-title">
                <div class="crm-form-modal-header"><div><p class="crm-eyebrow">Proyecto</p><h2 id="property-unit-modal-title" class="crm-section-title">Nueva unidad</h2></div><flux:button variant="ghost" icon="x-mark" wire:click="$set('showUnitForm', false)" aria-label="Cerrar" /></div>
            <form wire:submit="addUnit" class="crm-form-stack">
                <div class="crm-form-grid">
                    <flux:input wire:model="unitForm.unit_number" label="Numero" required />
                    <flux:input wire:model="unitForm.unit_type" label="Tipo" />
                    <flux:input wire:model="unitForm.tower" label="Torre" />
                    <flux:input wire:model="unitForm.floor" label="Piso" />
                    <flux:input wire:model="unitForm.area_m2" label="Area m2" type="number" step="0.01" />
                    <flux:input wire:model="unitForm.bedrooms" label="Dormitorios" type="number" />
                    <flux:input wire:model="unitForm.bathrooms" label="Banos" type="number" />
                    <flux:input wire:model="unitForm.parking_spaces" label="Cocheras" type="number" />
                    <flux:input wire:model="unitForm.price" label="Precio" type="number" step="0.01" />
                    <flux:select wire:model="unitForm.currency" label="Moneda"><option value="PEN">PEN</option><option value="USD">USD</option></flux:select>
                    <flux:select wire:model="unitForm.status" label="Estado">
                        @foreach (PropertyStatus::cases() as $case)
                            <option value="{{ $case->value }}">{{ $case->label() }}</option>
                        @endforeach
                    </flux:select>
                </div>
                <div class="crm-form-actions">
                    <flux:button type="button" wire:click="$set('showUnitForm', false)">Cancelar</flux:button>
                    <flux:button type="submit" variant="primary">Guardar unidad</flux:button>
                </div>
            </form>
                </section>
            </div>
        @endif

        <div class="crm-table-wrap">
            <table class="crm-table">
                <thead><tr><th>Unidad</th><th>Area</th><th>Distribucion</th><th>Precio</th><th>Estado</th><th>Acciones</th></tr></thead>
                <tbody>
                    @forelse ($this->record->units as $unit)
                        <tr wire:key="unit-{{ $unit->id }}">
                            <td>{{ $unit->unit_number }}<br><span class="crm-muted-caption">{{ $unit->tower ?: '-' }} {{ $unit->floor ?: '' }}</span></td>
                            <td>{{ $unit->area_m2 ?? '-' }} m2</td>
                            <td>{{ $unit->bedrooms ?? 0 }} dorm. / {{ $unit->bathrooms ?? 0 }} banos</td>
                            <td>{{ strtoupper($unit->currency) === 'USD' ? 'US$' : 'S/' }} {{ number_format((float) $unit->price, 2) }}</td>
                            <td><span class="crm-badge">{{ PropertyStatus::tryFrom($unit->status)?->label() ?? $unit->status }}</span></td>
                            <td>
                                @if ($unit->status !== PropertyStatus::Inactive->value)
                                    <flux:button size="sm" wire:click="changeUnitStatus({{ $unit->id }}, '{{ PropertyStatus::Inactive->value }}')">Inactivar</flux:button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><div class="crm-empty">Sin unidades registradas.</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</section>