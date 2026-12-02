<?php

use App\Enums\CommissionStatus;
use App\Models\Commission;
use Flux\Flux;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Comisiones')] class extends Component
{
    public string $status = '';

    public function mount(): void
    {
        Gate::authorize('viewAny', Commission::class);
    }

    public function approve(int $commissionId): void
    {
        $commission = Commission::query()->findOrFail($commissionId);
        Gate::authorize('update', $commission);

        $commission->update([
            'status' => CommissionStatus::Approved->value,
            'approved_by_user_id' => Auth::id(),
            'approved_at' => now(),
        ]);

        Flux::toast(variant: 'success', text: 'Comision aprobada.');
    }

    public function pay(int $commissionId): void
    {
        $commission = Commission::query()->findOrFail($commissionId);
        Gate::authorize('update', $commission);

        $commission->update([
            'status' => CommissionStatus::Paid->value,
            'paid_at' => now(),
        ]);

        Flux::toast(variant: 'success', text: 'Comision marcada como pagada.');
    }

    public function cancel(int $commissionId): void
    {
        $commission = Commission::query()->findOrFail($commissionId);
        Gate::authorize('update', $commission);

        $commission->update(['status' => CommissionStatus::Cancelled->value]);
        Flux::toast(variant: 'success', text: 'Comision cancelada.');
    }

    #[Computed]
    public function commissions(): Collection
    {
        return Commission::query()
            ->visibleFor(Auth::user())
            ->with(['sale.lead', 'sale.property', 'advisor'])
            ->when($this->status !== '', fn ($query) => $query->where('status', $this->status))
            ->latest()
            ->limit(150)
            ->get();
    }

    #[Computed]
    public function totals(): array
    {
        $commissions = $this->commissions;

        return [
            'pending' => $commissions->where('status', CommissionStatus::Pending->value)->sum('amount'),
            'approved' => $commissions->where('status', CommissionStatus::Approved->value)->sum('amount'),
            'paid' => $commissions->where('status', CommissionStatus::Paid->value)->sum('amount'),
        ];
    }
};
