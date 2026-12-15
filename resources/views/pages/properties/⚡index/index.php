<?php

use App\Enums\PropertyOperation;
use App\Enums\PropertyStatus;
use App\Models\Property;
use App\Models\PropertyImage;
use App\Models\PropertyType;
use App\Models\User;
use Flux\Flux;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

new #[Title('Propiedades')] class extends Component
{
    use WithFileUploads;

    #[Url]
    public string $search = '';

    public string $status = '';

    public string $operation = '';

    public string $district = '';

    public bool $showForm = false;

    public ?int $editingId = null;

    public array $form = [];

    public array $photos = [];

    public function mount(): void
    {
        Gate::authorize('viewAny', Property::class);
        $this->resetForm();
    }

    public function resetForm(): void
    {
        $this->editingId = null;
        $this->form = [
            'title' => '',
            'description' => '',
            'property_type_id' => PropertyType::query()->oldest('id')->value('id'),
            'operation_type' => PropertyOperation::Sale->value,
            'region' => '',
            'province' => '',
            'district' => '',
            'address' => '',
            'location_reference' => '',
            'building_name' => '',
            'latitude' => null,
            'longitude' => null,
            'price' => null,
            'currency' => 'PEN',
            'area_m2' => null,
            'built_area_m2' => null,
            'bedrooms' => null,
            'bathrooms' => null,
            'parking_spaces' => null,
            'floors' => null,
            'floor_number' => null,
            'year_built' => null,
            'developer' => '',
            'project_status' => '',
            'project_type' => '',
            'total_units' => null,
            'minimum_area' => null,
            'maximum_area' => null,
            'price_from' => null,
            'price_to' => null,
            'project_currency' => 'PEN',
            'construction_start' => null,
            'delivery_date' => null,
            'financing' => '',
            'attributes_json' => '',
            'status' => PropertyStatus::Available->value,
            'owner_name' => '',
            'owner_phone' => '',
            'assigned_user_id' => Auth::user()->isAsesor() ? Auth::id() : null,
        ];
        $this->photos = [];
    }

    public function create(): void
    {
        Gate::authorize('create', Property::class);
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $propertyId): void
    {
        $property = Property::query()->findOrFail($propertyId);
        Gate::authorize('update', $property);
        $this->editingId = $property->id;
        $this->form = [
            'title' => $property->title,
            'description' => $property->description,
            'property_type_id' => $property->property_type_id,
            'operation_type' => $property->operation_type,
            'region' => $property->region,
            'province' => $property->province,
            'district' => $property->district,
            'address' => $property->address,
            'location_reference' => $property->location_reference,
            'building_name' => $property->building_name,
            'latitude' => $property->latitude,
            'longitude' => $property->longitude,
            'price' => $property->price,
            'currency' => $property->currency,
            'area_m2' => $property->area_m2,
            'built_area_m2' => $property->built_area_m2,
            'bedrooms' => $property->bedrooms,
            'bathrooms' => $property->bathrooms,
            'parking_spaces' => $property->parking_spaces,
            'floors' => $property->floors,
            'floor_number' => $property->floor_number,
            'year_built' => $property->year_built,
            'developer' => $property->developer,
            'project_status' => $property->project_status,
            'project_type' => $property->project_type,
            'total_units' => $property->total_units,
            'minimum_area' => $property->minimum_area,
            'maximum_area' => $property->maximum_area,
            'price_from' => $property->price_from,
            'price_to' => $property->price_to,
            'project_currency' => $property->project_currency ?? 'PEN',
            'construction_start' => $property->construction_start?->format('Y-m-d'),
            'delivery_date' => $property->delivery_date?->format('Y-m-d'),
            'financing' => $property->financing,
            'attributes_json' => $property->attributes_json
                ? (json_encode($property->attributes_json, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) ?: '')
                : '',
            'status' => $property->status,
            'owner_name' => $property->owner_name,
            'owner_phone' => $property->owner_phone,
            'assigned_user_id' => $property->assigned_user_id,
        ];
        $this->photos = [];
        $this->showForm = true;
    }

    public function updatedFormPropertyTypeId(mixed $value): void
    {
        $this->clearUnusedTypeFields();
        $this->resetValidation();
    }

    public function save(): void
    {
        $property = $this->editingId ? Property::query()->findOrFail($this->editingId) : null;
        $property ? Gate::authorize('update', $property) : Gate::authorize('create', Property::class);

        $rules = [
            'form.title' => ['required', 'string', 'max:180'],
            'form.description' => ['nullable', 'string'],
            'form.property_type_id' => ['required', 'integer', 'exists:property_types,id'],
            'form.operation_type' => ['required', Rule::in(array_column(PropertyOperation::cases(), 'value'))],
            'form.region' => ['nullable', 'string', 'max:120'],
            'form.province' => ['nullable', 'string', 'max:120'],
            'form.district' => ['required', 'string', 'max:120'],
            'form.address' => ['required', 'string', 'max:255'],
            'form.location_reference' => ['nullable', 'string', 'max:255'],
            'form.building_name' => ['nullable', 'string', 'max:160'],
            'form.latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'form.longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'form.price' => ['nullable', 'numeric', 'min:0'],
            'form.currency' => ['nullable', Rule::in(['PEN', 'USD'])],
            'form.area_m2' => ['nullable', 'numeric', 'min:0'],
            'form.built_area_m2' => ['nullable', 'numeric', 'min:0'],
            'form.bedrooms' => ['nullable', 'integer', 'min:0'],
            'form.bathrooms' => ['nullable', 'integer', 'min:0'],
            'form.parking_spaces' => ['nullable', 'integer', 'min:0'],
            'form.floors' => ['nullable', 'integer', 'min:0'],
            'form.floor_number' => ['nullable', 'integer', 'min:0'],
            'form.year_built' => ['nullable', 'integer', 'min:1800', 'max:'.now()->year],
            'form.developer' => ['nullable', 'string', 'max:180'],
            'form.project_status' => ['nullable', 'string', 'max:60'],
            'form.project_type' => ['nullable', 'string', 'max:60'],
            'form.total_units' => ['nullable', 'integer', 'min:1'],
            'form.minimum_area' => ['nullable', 'numeric', 'min:0'],
            'form.maximum_area' => ['nullable', 'numeric', 'gte:form.minimum_area'],
            'form.price_from' => ['nullable', 'numeric', 'min:0'],
            'form.price_to' => ['nullable', 'numeric', 'gte:form.price_from'],
            'form.project_currency' => ['nullable', Rule::in(['PEN', 'USD'])],
            'form.construction_start' => ['nullable', 'date'],
            'form.delivery_date' => ['nullable', 'date', 'after_or_equal:form.construction_start'],
            'form.financing' => ['nullable', 'string', 'max:120'],
            'form.attributes_json' => ['nullable', 'json'],
            'form.status' => ['required', Rule::in(array_column(PropertyStatus::cases(), 'value'))],
            'form.owner_name' => ['nullable', 'string', 'max:160'],
            'form.owner_phone' => ['nullable', 'string', 'max:30'],
            'form.assigned_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'photos' => ['nullable', 'array', 'max:12'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ];

        if ($this->isProjectType()) {
            $rules['form.developer'] = ['required', 'string', 'max:180'];
            $rules['form.project_status'] = ['required', 'string', 'max:60'];
            $rules['form.project_type'] = ['required', 'string', 'max:60'];
            $rules['form.total_units'] = ['required', 'integer', 'min:1'];
            $rules['form.minimum_area'] = ['required', 'numeric', 'min:0'];
            $rules['form.price_from'] = ['required', 'numeric', 'min:0'];
            $rules['form.project_currency'] = ['required', Rule::in(['PEN', 'USD'])];
        } else {
            $rules['form.price'] = ['required', 'numeric', 'min:0'];
            $rules['form.currency'] = ['required', Rule::in(['PEN', 'USD'])];
            $rules['form.area_m2'] = ['required', 'numeric', 'min:0'];
        }

        $validated = $this->validate($rules);
        $propertyData = $validated['form'];

        if ($propertyData['attributes_json'] !== null && trim((string) $propertyData['attributes_json']) !== '') {
            $attributes = json_decode((string) $propertyData['attributes_json'], true);

            if (! is_array($attributes)) {
                $this->addError('form.attributes_json', 'Los atributos deben ser un objeto JSON.');

                return;
            }

            $propertyData['attributes_json'] = $attributes;
        } else {
            $propertyData['attributes_json'] = null;
        }

        if ($this->isProjectType()) {
            $propertyData['price'] = $propertyData['price_from'];
            $propertyData['currency'] = $propertyData['project_currency'];
            $propertyData['area_m2'] = $propertyData['minimum_area'];
        }

        $assignedUserId = $propertyData['assigned_user_id'] !== null ? (int) $propertyData['assigned_user_id'] : null;
        abort_unless(Auth::user()->canAssignTo($assignedUserId), 403);

        if ($this->photos !== []) {
            Gate::authorize('properties.upload_images');
        }

        if ($property instanceof Property) {
            $property->update($propertyData);
            Flux::toast(variant: 'success', text: 'Propiedad actualizada.');
        } else {
            $propertyData['code'] = $this->nextCode();
            $propertyData['created_by'] = Auth::id();
            $property = Property::query()->create($propertyData);
            Flux::toast(variant: 'success', text: 'Propiedad creada.');
        }

        $this->storeImages($property);

        $this->showForm = false;
        $this->resetForm();
    }

    public function changeStatus(int $propertyId, string $status): void
    {
        $property = Property::query()->findOrFail($propertyId);
        Gate::authorize('update', $property);
        $property->update(['status' => $status]);
        Flux::toast(variant: 'success', text: 'Estado actualizado.');
    }

    #[Computed]
    public function properties(): Collection
    {
        return Property::query()
            ->visibleFor(Auth::user())
            ->with(['type', 'assignedUser', 'images'])
            ->withCount('leads')
            ->when($this->search !== '', fn ($query) => $query->where(function ($query) {
                $query->where('title', 'like', '%'.$this->search.'%')
                    ->orWhere('code', 'like', '%'.$this->search.'%');
            }))
            ->when($this->status !== '', fn ($query) => $query->where('status', $this->status))
            ->when($this->operation !== '', fn ($query) => $query->where('operation_type', $this->operation))
            ->when($this->district !== '', fn ($query) => $query->where('district', 'like', '%'.$this->district.'%'))
            ->latest()
            ->limit(80)
            ->get();
    }

    #[Computed]
    public function propertyTypes(): Collection
    {
        return PropertyType::query()->where('status', 'active')->orderBy('name')->get();
    }

    #[Computed]
    public function selectedType(): ?PropertyType
    {
        $propertyTypeId = $this->form['property_type_id'] ?? null;

        return $propertyTypeId ? $this->propertyTypes->firstWhere('id', (int) $propertyTypeId) : null;
    }

    public function selectedTypeSlug(): string
    {
        return $this->selectedType?->slug ?? '';
    }

    public function typeUses(string $field): bool
    {
        return in_array($field, $this->typeSpecificFields(), true);
    }

    public function isProjectType(): bool
    {
        return $this->selectedTypeSlug() === 'proyecto-inmobiliario';
    }

    #[Computed]
    public function advisors(): Collection
    {
        $user = Auth::user();

        return User::query()
            ->where('status', 'active')
            ->when($user->isSupervisor(), fn ($query) => $query->where(function ($query) use ($user) {
                $query->whereKey($user->id)->orWhere('supervisor_user_id', $user->id);
            }))
            ->when($user->isAsesor(), fn ($query) => $query->whereKey($user->id))
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    private function nextCode(): string
    {
        $next = ((int) Property::query()->max('id')) + 1;

        return 'PROP-'.Str::padLeft((string) $next, 5, '0');
    }

    /**
     * @return string[]
     */
    private function typeSpecificFields(): array
    {
        return match ($this->selectedTypeSlug()) {
            'casa', 'casa-de-playa' => [
                'built_area_m2', 'bedrooms', 'bathrooms', 'parking_spaces', 'floors', 'year_built',
            ],
            'departamento' => [
                'building_name', 'built_area_m2', 'bedrooms', 'bathrooms', 'parking_spaces', 'floor_number', 'year_built',
            ],
            'duplex' => [
                'built_area_m2', 'bedrooms', 'bathrooms', 'parking_spaces', 'floors', 'floor_number', 'year_built',
            ],
            'local-comercial' => [
                'built_area_m2', 'parking_spaces', 'floors', 'floor_number', 'year_built',
            ],
            'oficina' => [
                'building_name', 'built_area_m2', 'parking_spaces', 'floor_number', 'year_built',
            ],
            'proyecto-inmobiliario' => [
                'developer', 'project_status', 'project_type', 'total_units', 'minimum_area', 'maximum_area',
                'price_from', 'price_to', 'project_currency', 'construction_start', 'delivery_date', 'financing',
            ],
            'terreno' => [],
            default => [
                'built_area_m2', 'bedrooms', 'bathrooms', 'parking_spaces', 'floors', 'floor_number', 'year_built',
            ],
        };
    }

    private function clearUnusedTypeFields(): void
    {
        $typeSpecificFields = [
            'building_name', 'built_area_m2', 'bedrooms', 'bathrooms', 'parking_spaces', 'floors', 'floor_number',
            'year_built', 'developer', 'project_status', 'project_type', 'total_units', 'minimum_area', 'maximum_area',
            'price_from', 'price_to', 'project_currency', 'construction_start', 'delivery_date', 'financing',
        ];

        foreach ($typeSpecificFields as $field) {
            if (! $this->typeUses($field)) {
                $this->form[$field] = $field === 'project_currency' ? 'PEN' : null;
            }
        }
    }

    private function storeImages(Property $property): void
    {
        if ($this->photos === []) {
            return;
        }

        $hasPrimaryImage = $property->images()->where('is_primary', true)->exists();
        $sortOrder = ((int) $property->images()->max('sort_order')) + 1;

        foreach ($this->photos as $photo) {
            $path = $photo->store('properties/'.$property->id, 'public');
            $dimensions = getimagesize($photo->getRealPath());

            PropertyImage::query()->create([
                'property_id' => $property->id,
                'file_name' => $photo->getClientOriginalName(),
                'storage_key' => $path,
                'mime_type' => $photo->getMimeType() ?: 'image/jpeg',
                'file_size' => $photo->getSize(),
                'width' => is_array($dimensions) ? ($dimensions[0] ?? null) : null,
                'height' => is_array($dimensions) ? ($dimensions[1] ?? null) : null,
                'is_primary' => ! $hasPrimaryImage,
                'sort_order' => $sortOrder,
            ]);

            $hasPrimaryImage = true;
            $sortOrder++;
        }
    }
};
