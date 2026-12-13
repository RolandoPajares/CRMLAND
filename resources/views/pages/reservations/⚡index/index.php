<?php

use App\Actions\Reservations\CreateReservationAction;
use App\Enums\PropertyOperation;
use App\Enums\PropertyStatus;
use App\Enums\ReservationApprovalStatus;
use App\Enums\ReservationStatus;
use App\Models\Lead;
use App\Models\Property;
use App\Models\PropertyType;
use App\Models\Reservation;
use App\Models\User;
use Flux\Flux;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

new #[Title('Reservas')] class extends Component
{
    use WithFileUploads;

    public string $search = '';

    public string $status = '';

    public string $approvalStatus = '';

    public string $advisor = '';

    public string $propertyType = '';

    public string $dateFrom = '';

    public string $dateTo = '';

    public bool $showFilters = false;

    public bool $showForm = false;

    public bool $showAllActivity = false;

    public array $form = [];

    public array $documents = [];

    public function mount(): void
    {
        Gate::authorize('viewAny', Reservation::class);
        $this->resetForm();
    }

    public function resetForm(): void
    {
        $user = Auth::user();

        $this->form = [
            'lead_id' => null,
            'property_id' => null,
            'advisor_user_id' => $user->isAsesor() ? $user->id : null,
            'supervisor_user_id' => $user->supervisor_user_id,
            'reserved_at' => now()->format('Y-m-d\\TH:i'),
            'expires_at' => now()->addDays(7)->format('Y-m-d\\TH:i'),
            'operation_type' => PropertyOperation::Sale->value,
            'channel' => 'PORTAL_WEB',
            'separation_amount' => 0,
            'currency' => 'PEN',
            'branch' => '',
            'priority' => 'NORMAL',
            'requires_approval' => true,
            'reservation_reason' => '',
            'payment_method' => '',
            'payment_bank' => '',
            'payment_operation' => '',
            'payment_date' => now()->format('Y-m-d\\TH:i'),
            'amount_paid' => 0,
            'payment_status' => 'PENDING',
            'payment_observation' => '',
        ];
        $this->documents = [];
    }

    public function create(): void
    {
        Gate::authorize('create', Reservation::class);
        $this->resetForm();
        $this->resetValidation();
        $this->showForm = true;
    }

    public function closeForm(): void
    {
        $this->showForm = false;
        $this->resetValidation();
    }

    public function toggleFilters(): void
    {
        $this->showFilters = ! $this->showFilters;
    }

    public function updatedFormPropertyId(mixed $value): void
    {
        $property = Property::query()->visibleFor(Auth::user())->find((int) $value);

        if ($property instanceof Property) {
            $this->form['operation_type'] = $property->operation_type;
            $this->form['currency'] = $property->currency ?: 'PEN';
        }

        $this->resetValidation('form.property_id');
    }

    public function save(CreateReservationAction $createReservation): void
    {
        Gate::authorize('create', Reservation::class);

        $validated = $this->validate([
            'form.lead_id' => ['required', 'integer', 'exists:leads,id'],
            'form.property_id' => ['required', 'integer', 'exists:properties,id'],
            'form.advisor_user_id' => ['required', 'integer', 'exists:users,id'],
            'form.supervisor_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'form.reserved_at' => ['required', 'date'],
            'form.expires_at' => ['required', 'date', 'after:now', 'after:form.reserved_at'],
            'form.operation_type' => ['required', Rule::in(array_column(PropertyOperation::cases(), 'value'))],
            'form.channel' => ['required', 'string', 'max:60'],
            'form.separation_amount' => ['nullable', 'numeric', 'min:0'],
            'form.currency' => ['required', Rule::in(['PEN', 'USD'])],
            'form.branch' => ['nullable', 'string', 'max:120'],
            'form.priority' => ['required', Rule::in(['LOW', 'NORMAL', 'HIGH'])],
            'form.requires_approval' => ['boolean'],
            'form.reservation_reason' => ['nullable', 'string', 'max:2000'],
            'form.payment_method' => ['nullable', 'string', 'max:80'],
            'form.payment_bank' => ['nullable', 'string', 'max:120'],
            'form.payment_operation' => ['nullable', 'string', 'max:120'],
            'form.payment_date' => ['nullable', 'date'],
            'form.amount_paid' => ['nullable', 'numeric', 'min:0'],
            'form.payment_status' => ['required', Rule::in(['PENDING', 'CONFIRMED', 'PARTIAL'])],
            'form.payment_observation' => ['nullable', 'string', 'max:2000'],
            'documents' => ['nullable', 'array', 'max:8'],
            'documents.*' => ['file', 'mimes:pdf,jpg,jpeg,png,doc,docx', 'max:10240'],
        ])['form'];

        $lead = Lead::query()->findOrFail((int) $validated['lead_id']);
        $property = Property::query()->findOrFail((int) $validated['property_id']);
        Gate::authorize('view', $lead);
        Gate::authorize('view', $property);
        abort_unless(Auth::user()->canAssignTo((int) $validated['advisor_user_id']), 403);

        try {
            $reservation = $createReservation->handle([
                ...$validated,
                'lead_id' => (int) $validated['lead_id'],
                'property_id' => (int) $validated['property_id'],
                'advisor_user_id' => (int) $validated['advisor_user_id'],
                'supervisor_user_id' => $validated['supervisor_user_id'] ? (int) $validated['supervisor_user_id'] : null,
                'documents_json' => null,
            ], Auth::user());
        } catch (RuntimeException $exception) {
            $this->addError('form.property_id', $exception->getMessage());

            return;
        }

        if ($this->documents !== []) {
            $reservation->update(['documents_json' => $this->storeDocuments($reservation)]);
        }

        $this->closeForm();
        $this->resetForm();
        Flux::toast(variant: 'success', text: 'Reserva creada correctamente.');
    }

    public function approve(int $reservationId): void
    {
        $reservation = Reservation::query()->findOrFail($reservationId);
        Gate::authorize('approve', $reservation);

        $reservation->update([
            'approval_status' => ReservationApprovalStatus::Approved->value,
            'approved_by_user_id' => Auth::id(),
            'approved_at' => now(),
        ]);

        Flux::toast(variant: 'success', text: 'Reserva aprobada.');
    }

    public function cancel(int $reservationId): void
    {
        $reservation = Reservation::query()->with('property')->findOrFail($reservationId);
        Gate::authorize('update', $reservation);

        DB::transaction(function () use ($reservation): void {
            $property = Property::query()
                ->whereKey($reservation->property_id)
                ->lockForUpdate()
                ->first();

            $lockedReservation = Reservation::query()
                ->whereKey($reservation->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $lockedReservation->update(['status' => ReservationStatus::Cancelled->value]);

            $hasActiveReservation = Reservation::query()
                ->where('property_id', $lockedReservation->property_id)
                ->where('status', ReservationStatus::Active->value)
                ->where('expires_at', '>', now())
                ->whereKeyNot($lockedReservation->getKey())
                ->exists();

            if (! $hasActiveReservation && $property?->status === PropertyStatus::Reserved->value) {
                $property->update(['status' => PropertyStatus::Available->value]);
            }
        });

        Flux::toast(variant: 'success', text: 'Reserva cancelada.');
    }

    public function clearFilters(): void
    {
        $this->reset('search', 'status', 'approvalStatus', 'advisor', 'propertyType', 'dateFrom', 'dateTo');
    }

    public function showPendingApprovals(): void
    {
        $this->status = ReservationStatus::Active->value;
        $this->approvalStatus = ReservationApprovalStatus::Pending->value;
        $this->showFilters = true;
    }

    public function toggleAllActivity(): void
    {
        $this->showAllActivity = ! $this->showAllActivity;
    }

    public function canApproveReservations(): bool
    {
        return Auth::user()->isAdministrador() || Auth::user()->isSupervisor();
    }

    #[Computed]
    public function reservations(): Collection
    {
        return $this->reservationQuery()
            ->with(['lead', 'property.type', 'property.images', 'user', 'supervisor'])
            ->latest('reserved_at')
            ->limit(120)
            ->get();
    }

    #[Computed]
    public function reservationMetrics(): array
    {
        $query = Reservation::query()->visibleFor(Auth::user());

        return [
            'active' => (clone $query)->where('status', ReservationStatus::Active->value)->count(),
            'pending' => (clone $query)->where('status', ReservationStatus::Active->value)
                ->where('approval_status', ReservationApprovalStatus::Pending->value)->count(),
            'expiring' => (clone $query)->where('status', ReservationStatus::Active->value)
                ->whereBetween('expires_at', [now(), now()->endOfDay()])->count(),
            'converted' => (clone $query)->where('status', ReservationStatus::Completed->value)->count(),
        ];
    }

    #[Computed]
    public function upcomingExpirations(): Collection
    {
        return Reservation::query()
            ->visibleFor(Auth::user())
            ->where('status', ReservationStatus::Active->value)
            ->whereBetween('expires_at', [now(), now()->addDays(7)->endOfDay()])
            ->with(['property.type', 'property.images'])
            ->orderBy('expires_at')
            ->limit(5)
            ->get();
    }

    #[Computed]
    public function recentReservations(): Collection
    {
        return Reservation::query()
            ->visibleFor(Auth::user())
            ->with('user')
            ->latest()
            ->limit($this->showAllActivity ? 30 : 5)
            ->get();
    }

    #[Computed]
    public function leads(): Collection
    {
        return Lead::query()
            ->visibleFor(Auth::user())
            ->orderBy('full_name')
            ->limit(150)
            ->get(['id', 'full_name', 'phone', 'email', 'assigned_user_id']);
    }

    #[Computed]
    public function properties(): Collection
    {
        return Property::query()
            ->visibleFor(Auth::user())
            ->where('status', PropertyStatus::Available->value)
            ->with('type')
            ->orderBy('title')
            ->limit(150)
            ->get(['id', 'code', 'title', 'district', 'address', 'price', 'currency', 'operation_type', 'property_type_id', 'assigned_user_id']);
    }

    #[Computed]
    public function selectedLead(): ?Lead
    {
        $leadId = $this->form['lead_id'] ?? null;

        return $leadId
            ? Lead::query()->visibleFor(Auth::user())->find((int) $leadId)
            : null;
    }

    #[Computed]
    public function selectedProperty(): ?Property
    {
        $propertyId = $this->form['property_id'] ?? null;

        return $propertyId
            ? Property::query()->visibleFor(Auth::user())->with(['type', 'images'])->find((int) $propertyId)
            : null;
    }

    #[Computed]
    public function propertyTypes(): Collection
    {
        return PropertyType::query()->where('status', 'active')->orderBy('name')->get(['id', 'name', 'slug']);
    }

    #[Computed]
    public function advisors(): Collection
    {
        $user = Auth::user();

        return User::query()
            ->where('status', 'active')
            ->when($user->isSupervisor(), fn (Builder $query) => $query->where(function (Builder $query) use ($user): void {
                $query->whereKey($user->id)->orWhere('supervisor_user_id', $user->id);
            }))
            ->when($user->isAsesor(), fn (Builder $query) => $query->whereKey($user->id))
            ->orderBy('name')
            ->get(['id', 'name', 'supervisor_user_id']);
    }

    #[Computed]
    public function supervisors(): Collection
    {
        $user = Auth::user();

        return User::query()
            ->where('status', 'active')
            ->when($user->isAdministrador(), fn (Builder $query) => $query->whereHas('role', fn (Builder $query) => $query->where('slug', 'supervisor')))
            ->when(! $user->isAdministrador(), fn (Builder $query) => $query->whereKey($user->supervisor_user_id ?: $user->id))
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    private function reservationQuery(): Builder
    {
        $query = Reservation::query()->visibleFor(Auth::user());

        return $query
            ->when($this->search !== '', function (Builder $query): void {
                $search = '%'.$this->search.'%';
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('code', 'like', $search)
                        ->orWhereHas('lead', fn (Builder $query) => $query->where('full_name', 'like', $search)->orWhere('phone', 'like', $search))
                        ->orWhereHas('property', fn (Builder $query) => $query->where('title', 'like', $search)->orWhere('code', 'like', $search));
                });
            })
            ->when($this->status !== '', fn (Builder $query) => $query->where('status', $this->status))
            ->when($this->approvalStatus !== '', fn (Builder $query) => $query->where('approval_status', $this->approvalStatus))
            ->when($this->advisor !== '', fn (Builder $query) => $query->where('user_id', (int) $this->advisor))
            ->when($this->propertyType !== '', fn (Builder $query) => $query->whereHas('property.type', fn (Builder $query) => $query->where('slug', $this->propertyType)))
            ->when($this->dateFrom !== '', fn (Builder $query) => $query->whereDate('reserved_at', '>=', $this->dateFrom))
            ->when($this->dateTo !== '', fn (Builder $query) => $query->whereDate('reserved_at', '<=', $this->dateTo));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function storeDocuments(Reservation $reservation): array
    {
        return collect($this->documents)
            ->map(function (mixed $document) use ($reservation): array {
                $path = $document->store('reservations/'.$reservation->id, 'local');

                return [
                    'file_name' => $document->getClientOriginalName(),
                    'storage_key' => $path,
                    'mime_type' => $document->getMimeType(),
                    'file_size' => $document->getSize(),
                ];
            })
            ->values()
            ->all();
    }
};
