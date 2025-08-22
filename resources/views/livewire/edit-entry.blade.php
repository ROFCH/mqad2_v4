<div>
    <flux:modal name="edit-entry"
                class="md:w-3xl mx-auto"
                wire:model.self="isOpen"
                x-enter-as-tab
    >
        @if($substance)
            <flux:heading size="lg">
                Eintrag "{{ $substance }}" bearbeiten
            </flux:heading>
        @endif
        <div class="space-y-2">
            <flux:input type="hidden" wire:model="modalData.value"/>

            <flux:select label="Sample ID" autofocus wire:model="modalData.sample_id" x-nav>
                <flux:select.option value="0">0</flux:select.option>
                <flux:select.option value="1">1</flux:select.option>
                <flux:select.option value="2">2</flux:select.option>
                <flux:select.option value="3">3</flux:select.option>
                <flux:select.option value="4">4</flux:select.option>
                <flux:select.option value="5">5</flux:select.option>
            </flux:select>

            <flux:input label="Staff ID" type="text" wire:model="modalData.staff_id" x-nav/>

            <flux:select label="Einheit" wire:model="modalData.unit_id" x-nav>
                @foreach ($unitsMenu as $index => $label)
                    <flux:select.option value="{{ $index }}" wire:key="units-symbol-{{ $index }}">
                        {{ $label }}
                    </flux:select.option>
                @endforeach
            </flux:select>

            <flux:input label="mm" type="text" wire:model="modalData.additional_value" x-nav/>
            <flux:input label="Device Num" type="text" wire:model="modalData.device_num" x-nav/>

            <flux:select
                label="Device ID"
                clearable
                wire:model="modalData.device_id"
                variant="combobox"
                :filter="false"
                x-nav
                x-on:flux-select.option-selected.window="$nextTick(() => $dispatch('nav:next'))"
                x-on:flux-select.close.window="$nextTick(() => $dispatch('nav:next'))">
                <x-slot name="input">
                    <flux:select.input wire:model.live="deviceSearch"/>
                </x-slot>
                @foreach ($this->devices as $device)
                    <flux:select.option value="{{ $device->id }}" wire:key="devicemenu-{{ $device->id }}">
                        {{ $device->id }} {{ $device->textde }}
                    </flux:select.option>
                @endforeach
            </flux:select>

            <flux:input label="Method ID" type="text" wire:model="modalData.method_id" x-nav/>
            <flux:input label="Serielnumber" type="text" wire:model="modalData.serialnumber" x-nav/>
            <flux:input label="Department" type="text" wire:model="modalData.department" x-nav/>
            <flux:input label="Room Num" type="text" wire:model="modalData.room_num" x-nav/>
        </div>
        <div class="flex gap-2 mt-6">
            <flux:spacer/>
            <flux:button type="button" variant="primary" wire:click.prevent="submit">aktualisieren</flux:button>
            <flux:modal.close>
                <flux:button variant="ghost">abbrechen</flux:button>
            </flux:modal.close>
        </div>
    </flux:modal>
</div>
