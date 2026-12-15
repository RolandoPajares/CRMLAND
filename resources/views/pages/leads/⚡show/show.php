<?php

use App\Enums\FollowUpPriority;
use App\Enums\FollowUpType;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\LeadNote;
use App\Models\Property;
use Flux\Flux;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Detalle de lead')] class extends Component
{
    public Lead $lead;

    public string $note = '';

    public array $followUp = [];

    public ?int $propertyId = null;

    public string $relationType = 'INTERESTED';

    public bool $showPropertyModal = false;

    public bool $showNoteModal = false;

    public bool $showFollowUpModal = false;

    public function mount(Lead $lead): void
    {
        Gate::authorize('view', $lead);
        $this->lead = $lead;
        $this->resetFollowUp();
    }

    public function resetFollowUp(): void
    {
        $this->followUp = [
            'type' => FollowUpType::Call->value,
            'scheduled_at' => now()->addDay()->format('Y-m-d\TH:i'),
            'priority' => FollowUpPriority::Normal->value,
            'note' => '',
        ];
    }

    public function addNote(): void
    {
        Gate::authorize('notes.create');

        $validated = $this->validate(['note' => ['required', 'string', 'max:1000']]);

        LeadNote::query()->create([
            'lead_id' => $this->lead->id,
            'user_id' => Auth::id(),
            'content' => $validated['note'],
        ]);

        $this->note = '';
        $this->showNoteModal = false;
        Flux::toast(variant: 'success', text: 'Nota agregada.');
    }

    public function createFollowUp(): void
    {
        Gate::authorize('followups.create');

        $validated = $this->validate([
            'followUp.type' => ['required', Rule::in(array_column(FollowUpType::cases(), 'value'))],
            'followUp.scheduled_at' => ['required', 'date'],
            'followUp.priority' => ['required', Rule::in(array_column(FollowUpPriority::cases(), 'value'))],
            'followUp.note' => ['nullable', 'string', 'max:1000'],
        ])['followUp'];

        FollowUp::query()->create([
            'lead_id' => $this->lead->id,
            'assigned_user_id' => $this->lead->assigned_user_id ?: Auth::id(),
            'type' => $validated['type'],
            'scheduled_at' => $validated['scheduled_at'],
            'priority' => $validated['priority'],
            'note' => $validated['note'] ?: null,
        ]);

        $this->lead->update(['next_follow_up_at' => $validated['scheduled_at']]);
        $this->resetFollowUp();
        $this->showFollowUpModal = false;
        Flux::toast(variant: 'success', text: 'Seguimiento programado.');
    }

    public function completeFollowUp(int $followUpId): void
    {
        $followUp = FollowUp::query()->findOrFail($followUpId);
        Gate::authorize('update', $followUp);

        $followUp->update([
            'status' => 'COMPLETED',
            'completed_at' => now(),
            'completed_by_user_id' => Auth::id(),
        ]);
        $this->lead->update(['last_contact_at' => now()]);
        Flux::toast(variant: 'success', text: 'Seguimiento completado.');
    }

    public function attachProperty(): void
    {
        Gate::authorize('properties.assign_lead');

        $validated = $this->validate([
            'propertyId' => ['required', 'integer', 'exists:properties,id'],
            'relationType' => ['required', Rule::in(['INTERESTED', 'SUGGESTED', 'VISITED', 'NEGOTIATING', 'REJECTED'])],
        ]);

        $property = Property::query()->findOrFail((int) $validated['propertyId']);
        Gate::authorize('view', $property);

        $this->lead->properties()->syncWithoutDetaching([
            $property->id => [
                'relation_type' => $validated['relationType'],
                'created_by' => Auth::id(),
                'created_at' => now(),
            ],
        ]);

        $this->propertyId = null;
        $this->showPropertyModal = false;
        Flux::toast(variant: 'success', text: 'Propiedad asociada.');
    }

    #[Computed]
    public function record(): Lead
    {
        return Lead::query()->with([
            'source',
            'pipelineStatus',
            'assignedUser',
            'notes.user',
            'followUps.assignedUser',
            'properties.type',
        ])->findOrFail($this->lead->id);
    }

    #[Computed]
    public function propertyOptions(): Collection
    {
        return Property::query()
            ->visibleFor(Auth::user())
            ->whereNot('status', 'SOLD')
            ->orderBy('title')
            ->limit(100)
            ->get(['id', 'code', 'title', 'district']);
    }
};
