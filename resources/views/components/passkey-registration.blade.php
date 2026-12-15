@assets
@vite('resources/js/passkeys.js')
@endassets

<div data-passkey-registration>
    <div data-passkey-unsupported hidden><flux:text>Las llaves de acceso no son compatibles con este navegador.</flux:text></div>
    <div data-passkey-registration-start hidden><flux:button variant="primary" icon="plus" data-passkey-show-form>Agregar llave de acceso</flux:button></div>
    <div data-passkey-registration-form class="space-y-4 rounded-lg border border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-800/50 p-4" hidden>
        <flux:input label="Nombre de la llave de acceso" data-passkey-name placeholder="Por ejemplo: computadora o telefono" />
        <flux:text class="!mt-1">Asigna un nombre para identificarla facilmente mas adelante.</flux:text>
        <p data-passkey-error hidden class="text-sm text-red-600 dark:text-red-400"></p>
        <div class="flex gap-2">
            <flux:button variant="primary" data-passkey-register>Registrar llave de acceso</flux:button>
            <flux:button variant="ghost" data-passkey-cancel>Cancelar</flux:button>
        </div>
    </div>
</div>
