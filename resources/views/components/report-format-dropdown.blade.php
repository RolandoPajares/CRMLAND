<flux:dropdown position="bottom" align="end">
    <flux:button icon="arrow-down-tray" variant="outline" wire:loading.attr="disabled">
        {{ $label }}
    </flux:button>

    <flux:menu>
        @foreach (App\Enums\ReportFormat::cases() as $format)
            <flux:menu.item
                as="button"
                type="button"
                :icon="$format->icon()"
                wire:click="{{ $calls[$format->value] }}"
                wire:loading.attr="disabled"
                wire:target="{{ $method }}"
            >{{ $format->label() }}</flux:menu.item>
        @endforeach
    </flux:menu>
</flux:dropdown>
