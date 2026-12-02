<flux:modal
    name="two-factor-setup-modal"
    class="md:min-w-md crm-configuracion-flux-modal-01"
    @close="closeModal"
>
        <div class="crm-configuracion-form-01">
            <div class="crm-configuracion-div-30">
                <div class="dark:border-stone-600 dark:bg-stone-800 crm-configuracion-div-31">
                    <div class="dark:border-stone-600 dark:bg-stone-200 crm-configuracion-div-32">
                        <div class="[&>div]:flex-1 dark:divide-stone-300 crm-configuracion-div-33">
                            @for ($i = 1; $i <= 5; $i++)
                                <div></div>
                            @endfor
                        </div>

                        <div class="[&>div]:flex-1 dark:divide-stone-300 crm-configuracion-div-34">
                            @for ($i = 1; $i <= 5; $i++)
                                <div></div>
                            @endfor
                        </div>

                        <flux:icon.qr-code class="dark:text-accent-foreground crm-configuracion-flux-icon-04"/>
                    </div>
                </div>

                <div class="crm-configuracion-div-35">
                    <flux:heading size="lg">{{ $this->modalConfig['title'] }}</flux:heading>
                    <flux:text>{{ $this->modalConfig['description'] }}</flux:text>
                </div>
            </div>

            @if ($showVerificationStep)
                <div class="crm-configuracion-form-01">
                    <div
                        class="crm-configuracion-div-36"
                        x-data
                        x-init="$nextTick(() => $el.querySelector('input')?.focus())"
                    >
                        <flux:otp
                            name="code"
                            wire:model="code"
                            length="6"
                            label="Codigo de autenticacion"
                            label:sr-only
                            class="crm-configuracion-flux-otp-01"
                        />
                    </div>

                    <div class="crm-configuracion-div-37">
                        <flux:button
                            variant="outline"
                            class="crm-configuracion-flux-button-02"
                            wire:click="resetVerification"
                        >
                            Volver
                        </flux:button>

                        <flux:button
                            variant="primary"
                            class="crm-configuracion-flux-button-02"
                            wire:click="confirmTwoFactor"
                            x-bind:disabled="$wire.code.length < 6"
                        >
                            Confirmar
                        </flux:button>
                    </div>
                </div>
            @else
                @error('setupData')
                    <flux:callout variant="danger" icon="x-circle" heading="{{ $message }}"/>
                @enderror

                <div class="crm-configuracion-div-38">
                    <div class="dark:border-stone-700 crm-configuracion-div-39">
                        @empty($qrCodeSvg)
                            <div class="dark:bg-stone-700 crm-configuracion-div-40">
                                <flux:icon.loading/>
                            </div>
                        @else
                            <div x-data class="crm-configuracion-div-41">
                                <div
                                    class="crm-configuracion-div-42"
                                    :style="($flux.appearance === 'dark' || ($flux.appearance === 'system' && $flux.dark)) ? 'filter: invert(1) brightness(1.5)' : ''"
                                >
                                    {!! $qrCodeSvg !!}
                                </div>
                            </div>
                        @endempty
                    </div>
                </div>

                <div>
                    <flux:button
                        :disabled="$errors->has('setupData')"
                        variant="primary"
                        class="crm-configuracion-section-01"
                        wire:click="showVerificationIfNecessary"
                    >
                        {{ $this->modalConfig['buttonText'] }}
                    </flux:button>
                </div>

                <div class="crm-form-stack">
                    <div class="crm-configuracion-div-43">
                        <div class="dark:bg-stone-600 crm-configuracion-div-44"></div>
                        <span class="dark:bg-stone-800 dark:text-stone-400 crm-configuracion-span-03">
                            o ingresa el codigo manualmente
                        </span>
                    </div>

                    <div
                        class="crm-configuracion-div-45"
                        x-data="{
                            copied: false,
                            async copy() {
                                try {
                                    await navigator.clipboard.writeText('{{ $manualSetupKey }}');
                                    this.copied = true;
                                    setTimeout(() => this.copied = false, 1500);
                                } catch (e) {
                                    console.warn('Could not copy to clipboard');
                                }
                            }
                        }"
                    >
                        <div class="dark:border-stone-700 crm-configuracion-div-46">
                            @empty($manualSetupKey)
                                <div class="dark:bg-stone-700 crm-configuracion-div-47">
                                    <flux:icon.loading variant="mini"/>
                                </div>
                            @else
                                <input
                                    type="text"
                                    readonly
                                    value="{{ $manualSetupKey }}"
                                    class="dark:text-stone-100 crm-configuracion-input-01"
                                />

                                <button
                                    @click="copy()"
                                    class="dark:border-stone-600 crm-configuracion-button-01"
                                >
                                    <flux:icon.document-duplicate x-show="!copied" variant="outline"></flux:icon>
                                    <flux:icon.check
                                        x-show="copied"
                                        variant="solid"
                                        class="crm-configuracion-flux-icon-05"
                                    ></flux:icon>
                                </button>
                            @endempty
                        </div>
                    </div>
                </div>
            @endif
        </div>
</flux:modal>