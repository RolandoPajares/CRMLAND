@assets
@vite('resources/js/passkeys.js')
@endassets

<div data-passkey-verify data-options-route="{{ $optionsUrl }}" data-submit-route="{{ $submitUrl }}" hidden>
    <div class="grid gap-2">
        <flux:button variant="outline" icon="finger-print" class="w-full" data-passkey-submit>
            <span data-passkey-idle>{{ $label }}</span>
            <span data-passkey-loading hidden>{{ $loadingLabel }}</span>
        </flux:button>
        <p data-passkey-error hidden class="text-sm text-center text-red-600 dark:text-red-400"></p>
    </div>

    <div class="relative my-6">
        <div class="absolute inset-0 flex items-center"><div class="w-full border-t border-zinc-200 dark:border-zinc-700"></div></div>
        <div class="relative flex justify-center text-xs uppercase"><span class="px-2 text-white bg-transparent">{{ $separator }}</span></div>
    </div>
</div>
