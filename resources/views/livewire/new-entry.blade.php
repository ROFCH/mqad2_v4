<div>
    <flux:modal name="new-entry"
                class="md:w-3xl mx-auto"
                wire:model.self="isOpen"
                x-enter-as-tab
    >

        <flux:heading size="lg">Eintrag hinzufügen</flux:heading>
        <flux:separator class="my-4"/>
        <div class="space-y-2">
            <flux:select label="Methode" autofocus wire:model.live="method_id" variant="combobox" :filter="false">
                <x-slot name="input">
                    <flux:select.input wire:model.live="search"/>
                </x-slot>
                @foreach ($this->methods as $method)
                    <flux:select.option value="{{ $method->id }}" wire:key="{{ $method->id }}">
                        {{ $method->number }} {{ $method->substancede }}
                    </flux:select.option>
                @endforeach
            </flux:select>


            <div class="grid grid-cols-3 gap-4 w-full">
                <div class="col-span-2">
                    <flux:input label="Wert" type="text" wire:model="value"/>
                </div>
                <flux:select label="Einheit" wire:model.live="unit_id" :disabled="$method_id == null">
                    @dump($unitsMenu)
                    @foreach ($unitsMenu as $index => $label)
                        <flux:select.option value="{{ $index }}" wire:key="modal-units-symbol-{{ $index }}">
                            {{ $label }}
                        </flux:select.option>
                    @endforeach
                </flux:select>
            </div>
            <flux:select label="Sample ID" wire:model="sample_id">
                <flux:select.option value="0">0</flux:select.option>
                <flux:select.option value="1">1</flux:select.option>
                <flux:select.option value="2">2</flux:select.option>
                <flux:select.option value="3">3</flux:select.option>
                <flux:select.option value="4">4</flux:select.option>
                <flux:select.option value="5">5</flux:select.option>
            </flux:select>
        </div>
        <div class="flex gap-2 mt-6">
            <flux:spacer/>
            <flux:button type="button" variant="primary" wire:click.prevent="submitModal">hinzufügen</flux:button>
            <flux:modal.close>
                <flux:button variant="ghost">abbrechen</flux:button>
            </flux:modal.close>
        </div>
    </flux:modal>
</div>
