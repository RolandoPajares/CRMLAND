<?php

use App\Enums\PropertyStatus;
use App\Models\Lead;
use App\Models\Property;
use App\Models\PropertyImage;
use App\Models\PropertyUnit;
use Flux\Flux;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

new #[Title('Detalle de propiedad')] class extends Component
{
    use WithFileUploads;

    public Property $property;

    public array $photos = [];

    public ?int $leadId = null;

    public string $relationType = 'INTERESTED';

    public bool $showImageModal = false;

    public bool $showLeadModal = false;

    public bool $showUnitForm = false;

    public array $unitForm = [];

    public function mount(Property $property): void
    {
        Gate::authorize('view', $property);
        $this->property = $property;
        $this->resetUnitForm();
    }

    public function uploadImages(): void
    {
        Gate::authorize('properties.upload_images');
        Gate::authorize('update', $this->record);

        $validated = $this->validate([
            'photos' => ['required', 'array', 'max:8'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $hasPrimaryImage = $this->record->images->contains('is_primary', true);

        foreach ($validated['photos'] as $photo) {
            $path = $photo->store('properties/'.$this->property->id, 'public');
            $dimensions = @getimagesize($photo->getRealPath()) ?: [null, null];

            PropertyImage::query()->create([
                'property_id' => $this->property->id,
                'file_name' => $photo->getClientOriginalName(),
                'storage_key' => $path,
                'mime_type' => $photo->getMimeType() ?: 'image/jpeg',
                'file_size' => $photo->getSize(),
                'width' => $dimensions[0],
                'height' => $dimensions[1],
                'is_primary' => ! $hasPrimaryImage,
                'sort_order' => $this->record->images->count() + 1,
            ]);

            $hasPrimaryImage = true;
        }

        $this->photos = [];
        $this->showImageModal = false;
        Flux::toast(variant: 'success', text: 'Imagenes cargadas.');
    }

    public function setPrimary(int $imageId): void
    {
        Gate::authorize('properties.upload_images');
        Gate::authorize('update', $this->record);

        PropertyImage::query()
            ->where('property_id', $this->property->id)
            ->update(['is_primary' => false]);

        PropertyImage::query()
            ->where('property_id', $this->property->id)
            ->whereKey($imageId)
            ->update(['is_primary' => true]);

        Flux::toast(variant: 'success', text: 'Imagen principal actualizada.');
    }

    public function deleteImage(int $imageId): void
    {
        Gate::authorize('properties.delete_images');
        Gate::authorize('update', $this->record);

        $image = PropertyImage::query()
            ->where('property_id', $this->property->id)
            ->findOrFail($imageId);

        Storage::disk('public')->delete($image->storage_key);
        $image->delete();

        Flux::toast(variant: 'success', text: 'Imagen eliminada.');
    }

    public function attachLead(): void
    {
        Gate::authorize('properties.assign_lead');

        $validated = $this->validate([
            'leadId' => ['required', 'integer', 'exists:leads,id'],
            'relationType' => ['required', Rule::in(['INTERESTED', 'SUGGESTED', 'VISITED', 'NEGOTIATING', 'REJECTED'])],
        ]);

        $lead = Lead::query()->findOrFail((int) $validated['leadId']);
        Gate::authorize('view', $lead);

        $this->record->leads()->syncWithoutDetaching([
            $lead->id => [
                'relation_type' => $validated['relationType'],
                'created_by' => Auth::id(),
                'created_at' => now(),
            ],
        ]);

        $this->leadId = null;
        $this->showLeadModal = false;
        Flux::toast(variant: 'success', text: 'Lead asociado.');
    }

    public function resetUnitForm(): void
    {
        $this->unitForm = [
            'unit_number' => '',
            'unit_type' => '',
            'tower' => '',
            'floor' => '',
            'area_m2' => null,
            'bedrooms' => null,
            'bathrooms' => null,
            'parking_spaces' => null,
            'price' => null,
            'currency' => 'PEN',
            'status' => PropertyStatus::Available->value,
        ];
    }

    public function toggleUnitForm(): void
    {
        $this->showUnitForm = ! $this->showUnitForm;
    }

    public function addUnit(): void
    {
        Gate::authorize('update', $this->record);

        $validated = $this->validate([
            'unitForm.unit_number' => [
                'required',
                'string',
                'max:80',
                Rule::unique('property_units', 'unit_number')->where('property_id', $this->property->id),
            ],
            'unitForm.unit_type' => ['nullable', 'string', 'max:80'],
            'unitForm.tower' => ['nullable', 'string', 'max:80'],
            'unitForm.floor' => ['nullable', 'string', 'max:40'],
            'unitForm.area_m2' => ['nullable', 'numeric', 'min:0'],
            'unitForm.bedrooms' => ['nullable', 'integer', 'min:0'],
            'unitForm.bathrooms' => ['nullable', 'integer', 'min:0'],
            'unitForm.parking_spaces' => ['nullable', 'integer', 'min:0'],
            'unitForm.price' => ['nullable', 'numeric', 'min:0'],
            'unitForm.currency' => ['required', Rule::in(['PEN', 'USD'])],
            'unitForm.status' => ['required', Rule::in(array_column(PropertyStatus::cases(), 'value'))],
        ])['unitForm'];

        PropertyUnit::query()->create([
            ...$validated,
            'property_id' => $this->property->id,
        ]);

        $this->showUnitForm = false;
        $this->resetUnitForm();
        Flux::toast(variant: 'success', text: 'Unidad registrada.');
    }

    public function changeUnitStatus(int $unitId, string $status): void
    {
        Gate::authorize('update', $this->record);

        PropertyUnit::query()
            ->where('property_id', $this->property->id)
            ->whereKey($unitId)
            ->update(['status' => $status]);

        Flux::toast(variant: 'success', text: 'Unidad actualizada.');
    }

    #[Computed]
    public function record(): Property
    {
        return Property::query()->with([
            'type',
            'assignedUser',
            'creator',
            'images',
            'units',
            'leads.assignedUser',
        ])->findOrFail($this->property->id);
    }

    #[Computed]
    public function leadOptions(): Collection
    {
        return Lead::query()
            ->visibleFor(Auth::user())
            ->with('assignedUser')
            ->orderBy('full_name')
            ->limit(100)
            ->get(['id', 'full_name', 'phone', 'assigned_user_id']);
    }
};
