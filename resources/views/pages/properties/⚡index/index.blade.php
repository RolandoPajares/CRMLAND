<section class="crm-page">
    <header class="crm-page-header">
        <div>
            <p class="crm-eyebrow">Catalogo comercial</p>
            <h1 class="crm-module-title">Propiedades</h1>
            <p class="crm-module-description">Inmuebles, proyectos, disponibilidad y asesor asignado.</p>
        </div>
        <div class="crm-actions">
            <flux:button icon="arrow-path" wire:click="$refresh">Actualizar</flux:button>
            @can('create', \App\Models\Property::class)
                <flux:button icon="plus" variant="primary" wire:click="create">Nueva propiedad</flux:button>
            @endcan
        </div>
    </header>

    <section class="crm-card crm-propiedades-section-01">
        <div class="lg:grid-cols-[1fr_220px] lg:items-center crm-propiedades-div-01">
            <div>
                <p class="crm-eyebrow">Ruta privada &gt; Propiedades</p>
                <h2 class="crm-propiedades-h2-01">Mas que propiedades, conectamos personas</h2>
            </div>
            <img class="crm-propiedades-img-01" src="{{ asset('assets/img/casa.jpg') }}" alt="">
        </div>
    </section>

    <section class="crm-card">
        <div class="crm-toolbar">
            <flux:input wire:model.live.debounce.350ms="search" label="Buscar" placeholder="Codigo o titulo" />
            <flux:select wire:model.live="status" label="Estado"><option value="">Todos</option>@foreach (App\Enums\PropertyStatus::cases() as $case)<option value="{{ $case->value }}">{{ $case->label() }}</option>@endforeach</flux:select>
            <flux:select wire:model.live="operation" label="Operacion"><option value="">Todas</option>@foreach (App\Enums\PropertyOperation::cases() as $case)<option value="{{ $case->value }}">{{ $case->label() }}</option>@endforeach</flux:select>
            <flux:input wire:model.live.debounce.350ms="district" label="Distrito" />
        </div>
    </section>

    @if ($showForm)
        <div class="crm-form-modal-layer" wire:key="property-form-modal" wire:keydown.escape="$set('showForm', false)" tabindex="-1">
            <button type="button" class="crm-form-modal-backdrop" wire:click="$set('showForm', false)" aria-label="Cerrar formulario"></button>
        <section class="crm-card crm-panel-pad crm-form-modal-dialog" role="dialog" aria-modal="true">
            <div class="crm-section-heading">
                <div><p class="crm-eyebrow">{{ $editingId ? 'Edicion' : 'Registro' }}</p><h2 class="crm-section-title">{{ $editingId ? 'Editar propiedad' : 'Nueva propiedad' }}</h2></div>
                <flux:button icon="x-mark" wire:click="$set('showForm', false)">Cerrar</flux:button>
            </div>
            <form wire:submit="save" class="crm-form-stack">
                <div class="crm-propiedades-form-section">
                    <div>
                        <p class="crm-eyebrow">Identificacion</p>
                        <h3 class="crm-propiedades-form-section-title">Datos generales</h3>
                    </div>
                    <div class="crm-form-grid">
                    <flux:input wire:model="form.title" label="Titulo" required />
                    <flux:select wire:model.live="form.property_type_id" label="Tipo" required>@foreach ($this->propertyTypes as $type)<option value="{{ $type->id }}">{{ $type->name }}</option>@endforeach</flux:select>
                    <flux:select wire:model="form.operation_type" label="Operacion">@foreach (App\Enums\PropertyOperation::cases() as $case)<option value="{{ $case->value }}">{{ $case->label() }}</option>@endforeach</flux:select>
                    <flux:select wire:model="form.status" label="Estado">@foreach (App\Enums\PropertyStatus::cases() as $case)<option value="{{ $case->value }}">{{ $case->label() }}</option>@endforeach</flux:select>
                    </div>
                </div>

                <div class="crm-propiedades-form-section">
                    <div>
                        <p class="crm-eyebrow">Ubicacion</p>
                        <h3 class="crm-propiedades-form-section-title">Donde se encuentra la propiedad</h3>
                    </div>
                    <div class="crm-form-grid">
                    <flux:input wire:model="form.region" label="Region" />
                    <flux:input wire:model="form.province" label="Provincia" />
                    <flux:input wire:model="form.district" label="Distrito" required />
                    <flux:input wire:model="form.address" label="Direccion" required />
                    <flux:input wire:model="form.location_reference" label="Referencia de ubicacion" />
                    <flux:input wire:model="form.latitude" label="Latitud" type="number" step="0.00000001" placeholder="-90 a 90" />
                    <flux:input wire:model="form.longitude" label="Longitud" type="number" step="0.00000001" placeholder="-180 a 180" />
                    </div>
                </div>

                <div wire:key="property-specific-fields-{{ $this->selectedTypeSlug() }}">
                @if ($this->isProjectType())
                    <div class="crm-propiedades-form-section">
                        <div>
                            <p class="crm-eyebrow">Proyecto inmobiliario</p>
                            <h3 class="crm-propiedades-form-section-title">Informacion del proyecto</h3>
                        </div>
                        <div class="crm-form-grid">
                            <flux:input wire:model="form.developer" label="Desarrollador" required />
                            <flux:input wire:model="form.project_type" label="Tipo de proyecto" placeholder="Residencial, mixto..." required />
                            <flux:input wire:model="form.project_status" label="Estado del proyecto" placeholder="En planos, en construccion..." required />
                            <flux:input wire:model="form.total_units" label="Total de unidades" type="number" min="1" required />
                            <flux:input wire:model="form.minimum_area" label="Area minima m2" type="number" step="0.01" required />
                            <flux:input wire:model="form.maximum_area" label="Area maxima m2" type="number" step="0.01" />
                            <flux:input wire:model="form.price_from" label="Precio desde" type="number" step="0.01" required />
                            <flux:input wire:model="form.price_to" label="Precio hasta" type="number" step="0.01" />
                            <flux:select wire:model="form.project_currency" label="Moneda del proyecto" required><option value="PEN">PEN</option><option value="USD">USD</option></flux:select>
                            <flux:input wire:model="form.construction_start" label="Inicio de construccion" type="date" />
                            <flux:input wire:model="form.delivery_date" label="Fecha de entrega" type="date" />
                            <flux:input wire:model="form.financing" label="Financiamiento" placeholder="Bancos, cuotas, contado..." />
                        </div>
                    </div>
                @else
                    <div class="crm-propiedades-form-section">
                        <div>
                            <p class="crm-eyebrow">Comercial</p>
                            <h3 class="crm-propiedades-form-section-title">Precio y dimensiones</h3>
                        </div>
                        <div class="crm-form-grid">
                            <flux:input wire:model="form.price" label="Precio" type="number" step="0.01" required />
                            <flux:select wire:model="form.currency" label="Moneda" required><option value="PEN">PEN</option><option value="USD">USD</option></flux:select>
                            <flux:input wire:model="form.area_m2" label="Area total m2" type="number" step="0.01" required />
                            @if ($this->typeUses('built_area_m2'))
                                <flux:input wire:model="form.built_area_m2" label="Area construida m2" type="number" step="0.01" />
                            @endif
                            @if ($this->typeUses('bedrooms'))
                                <flux:input wire:model="form.bedrooms" label="Dormitorios" type="number" min="0" />
                            @endif
                            @if ($this->typeUses('bathrooms'))
                                <flux:input wire:model="form.bathrooms" label="Banos" type="number" min="0" />
                            @endif
                            @if ($this->typeUses('parking_spaces'))
                                <flux:input wire:model="form.parking_spaces" label="Cocheras" type="number" min="0" />
                            @endif
                            @if ($this->typeUses('floors'))
                                <flux:input wire:model="form.floors" label="Niveles" type="number" min="0" />
                            @endif
                            @if ($this->typeUses('building_name'))
                                <flux:input wire:model="form.building_name" label="Edificio" />
                            @endif
                            @if ($this->typeUses('floor_number'))
                                <flux:input wire:model="form.floor_number" label="Piso" type="number" min="0" />
                            @endif
                            @if ($this->typeUses('year_built'))
                                <flux:input wire:model="form.year_built" label="Año de construccion" type="number" min="1800" max="{{ now()->year }}" />
                            @endif
                        </div>
                    </div>
                @endif
                </div>

                <div class="crm-propiedades-form-section">
                    <div>
                        <p class="crm-eyebrow">Responsables</p>
                        <h3 class="crm-propiedades-form-section-title">Propietario y asesor</h3>
                    </div>
                    <div class="crm-form-grid">
                        <flux:select wire:model="form.assigned_user_id" label="Asesor"><option value="">Sin asignar</option>@foreach ($this->advisors as $advisor)<option value="{{ $advisor->id }}">{{ $advisor->name }}</option>@endforeach</flux:select>
                        <flux:input wire:model="form.owner_name" label="Propietario" />
                        <flux:input wire:model="form.owner_phone" label="Telefono propietario" />
                    </div>
                </div>

                <flux:textarea wire:model="form.description" label="Descripcion" />

                <div class="crm-propiedades-form-section">
                    <div>
                        <p class="crm-eyebrow">Galeria</p>
                        <h3 class="crm-propiedades-form-section-title">Imagenes de la propiedad</h3>
                        <p class="crm-module-description">Acepta JPG, PNG o WEBP en cualquier proporcion. Se guardan automaticamente sus dimensiones, peso y orden.</p>
                    </div>
                    @can('properties.upload_images')
                        <flux:input wire:model="photos" type="file" label="Seleccionar imagenes" multiple accept="image/jpeg,image/png,image/webp" />
                        <p class="crm-propiedades-upload-help">Maximo 12 imagenes de hasta 10 MB cada una. La primera sera la imagen principal.</p>
                        @if ($photos !== [])
                            <div class="crm-propiedades-image-preview-grid">
                                @foreach ($photos as $photo)
                                    <div class="crm-propiedades-image-preview" wire:key="new-photo-{{ $loop->index }}">
                                        <img src="{{ $photo->temporaryUrl() }}" alt="Vista previa de {{ $photo->getClientOriginalName() }}">
                                        <span>{{ $photo->getClientOriginalName() }}</span>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    @else
                        <p class="crm-module-description">Tu perfil puede registrar la propiedad, pero no tiene permiso para cargar imagenes.</p>
                    @endcan
                </div>

                <div class="crm-propiedades-form-section">
                    <div>
                        <p class="crm-eyebrow">Campos adicionales</p>
                        <h3 class="crm-propiedades-form-section-title">Atributos personalizados</h3>
                    </div>
                    <flux:textarea wire:model="form.attributes_json" label="Atributos JSON" placeholder="{&quot;vista&quot;: &quot;Parque&quot;, &quot;mascotas&quot;: true}" />
                </div>

                <div class="crm-form-actions">
                    <flux:button type="button" wire:click="$set('showForm', false)">Cancelar</flux:button>
                    <flux:button type="submit" variant="primary">Guardar</flux:button>
                </div>
            </form>
        </section>
        </div>
    @endif

    <section class="crm-grid crm-grid--cards">
        @forelse ($this->properties as $property)
            <article class="crm-card crm-propiedades-section-01" wire:key="property-{{ $property->id }}">
                <div class="crm-propiedades-div-03">
                    @php($image = $property->images->first())
                    @if ($image)
                        <img class="crm-propiedades-img-02" src="{{ Storage::url($image->storage_key) }}" alt="{{ $property->title }}">
                    @else
                        <div class="crm-propiedades-div-04">Sin foto</div>
                    @endif
                </div>
                <div class="crm-propiedades-div-05">
                    <div class="crm-propiedades-div-06">
                        <div>
                            <a class="crm-propiedades-a-01" href="{{ route('properties.show', $property) }}" wire:navigate>{{ $property->title }}</a>
                            <p class="crm-module-description">{{ $property->code }} - {{ $property->district }}</p>
                        </div>
                        <span class="crm-badge {{ $property->status === 'AVAILABLE' ? 'crm-badge--success' : ($property->status === 'SOLD' ? 'crm-badge--danger' : 'crm-badge--warning') }}">{{ $property->statusLabel() }}</span>
                    </div>
                    <div class="crm-propiedades-div-07">
                        <span>{{ $property->type?->name }}</span><span>{{ $property->operationLabel() }}</span><span>{{ $property->area_m2 }} m2</span>
                    </div>
                    <strong class="crm-propiedades-strong-01">{{ $property->priceDisplay() }}</strong>
                    <div class="crm-actions">
                        <flux:button size="sm" :href="route('properties.show', $property)" icon="eye" wire:navigate>Ver</flux:button>
                        @can('update', $property)<flux:button size="sm" icon="pencil-square" wire:click="edit({{ $property->id }})">Editar</flux:button>@endcan
                        @can('update', $property)
                            @if ($property->status !== 'INACTIVE')
                                <flux:button size="sm" icon="archive-box" wire:click="changeStatus({{ $property->id }}, 'INACTIVE')">Inactivar</flux:button>
                            @endif
                        @endcan
                    </div>
                </div>
            </article>
        @empty
            <section class="crm-card crm-empty">No hay propiedades con estos filtros.</section>
        @endforelse
    </section>
</section>
