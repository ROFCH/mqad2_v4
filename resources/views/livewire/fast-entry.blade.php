<div x-init="
const fastEntryId = $wire.__instance.id;
    window.addEventListener('all-rows-updated', e => {
        try { allRows = e.detail.rows; } catch (_) {}
        if ($el && $el.__x && $el.__x.$data) { $el.__x.$data.allRows = e.detail.rows; }
    });

    window.addEventListener('rowEdited', e => {
        const { id, data } = e.detail;
        $wire.data[id] = { ...$wire.data[id], ...data };
    });

    window.addEventListener('keydown', e => {
    if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
        e.preventDefault();
        e.stopPropagation();

        let el = e.target.closest('[data-entry-id]');
        if (!el) {
            const active = document.activeElement;
            el = active?.closest?.('[data-entry-id]') ?? document.querySelector('.results [data-entry-id]');
        }
        const id = el?.dataset?.entryId;
        if (!id) return;

        $wire.dispatch('openEditModal', { data: allRows[id] });
        return;
    }

    if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'j') {
        e.preventDefault();
        e.stopPropagation();
        $wire.dispatch('openNewEntryModal');
        return;
    }
    if ((e.metaKey || e.ctrlKey) && e.shiftKey && e.key.toLowerCase() === 'j') {
        e.preventDefault();
        e.stopPropagation();
        $wire.dispatch('openNewEntryModal');
        return;
    }
})"
     x-data="{
        allRows: @entangle('data')
    }">

    <livewire:edit-entry/>
    <livewire:new-entry/>


    <livewire:participation-selector/>

    <flux:separator class="my-8"/>
    @if($address)
        <div class="mb-8 space-y-2">
            <flux:heading size="xl">Schnelleingabe</flux:heading>
            <flux:text>#{{ $address->id }}: {{ $address->name }}
                , {{ $address->country }} {{ $address->postal_code }} {{ $address->city }}</flux:text>
            <flux:text>Ringversuch {{ $survey->quarter }}-{{ $survey->year }}</flux:text>
        </div>
    @endif

    @if($loading)
        <div class="flex justify-start items-center">
            @if($address_id)
                <flux:icon.loading class="mr-2"/>
                <flux:text>Lade Einträge...</flux:text>
            @else
                <flux:text>Kein Teilnehmer ausgewählt</flux:text>
            @endif
        </div>
    @endif

    @if($data)
        <form wire:submit="submit">

            <flux:table
                x-enter-as-tab
                @keydown.ctrl.enter.prevent="$wire.submit()"
                @keydown.meta.enter.prevent="$wire.submit()"
                class="results" x-data x-init="$nextTick(() => setTimeout(() => {
        document.querySelector('.auto-focus')?.focus();
        document.querySelector('.auto-focus')?.select?.();
    }, 100))">
                <flux:table.columns>
                    <flux:table.column>#</flux:table.column>
                    <flux:table.column>Substanz / Gerät</flux:table.column>
                    <flux:table.column>Methode</flux:table.column>
                    <flux:table.column>Wert</flux:table.column>
                    <flux:table.column>Toleranz</flux:table.column>
                    <flux:table.column>Gerätenummer</flux:table.column>
                    <flux:table.column>Zusatzmethode</flux:table.column>
                    <flux:table.column>mm</flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @forelse($data AS $id => $item)
                        <flux:table.row wire:key="tablerow-{{ $id }}"
                                        data-entry-id="{{ $id }}"
                                        x-data="() => ({ focused: false })"
                                        x-bind:class="focused ? 'bg-blue-50' : ''"
                        >
                            <flux:table.cell variant="strong" class="!text-gray-400">
                                {{ $loop->iteration }})
                            </flux:table.cell>
                            <flux:table.cell>
                                <div class="flex items-center justify-between">
                                    <div>
                                <span class="mr-2 font-semibold">
                                    {{ $item['code'] }}: {{ $item['substance']}}<br>
                                </span>
                                        {{ $item['instrument'] }}
                                    </div>
                                    <flux:tooltip content="Sample ID">
                                        <flux:badge color="gray" size="sm"
                                                    inset="top bottom"
                                                    wire:text="data[{{ $id }}]['sample_id']"></flux:badge>
                                    </flux:tooltip>
                                </div>
                            </flux:table.cell>
                            <flux:table.cell>
                                {{ $item['method_number'] }}
                            </flux:table.cell>
                            <flux:table.cell>
                                <flux:input.group>
                                    <flux:input wire:model.blur="data.{{$id}}.value"
                                                tabindex="{{ $loop->iteration }}"
                                                data-entry-id="{{ $id }}"
                                                x-on:focus="focused = true"
                                                x-on:blur.debounce.100ms="focused = false"
                                                x-on:blur="
                                        focused = false;
    const raw = parseFloat($event.target.value.replace(',', '.'));
    if (!isNaN(raw)) {
        $event.target.value = raw.toFixed(5);
        $event.target.dispatchEvent(new Event('input')); // Livewire aktualisieren
    }
"
                                                class="focusable"
                                                class:input="text-right {{ $loop->first ? 'auto-focus' : '' }}"/>
                                    <flux:input.group.suffix
                                        class="w-22 text-left text-xs !px-2">{!! $this->getUnitSymbol($item['unit_id']) ?? '&nbsp;' !!}</flux:input.group.suffix>
                                </flux:input.group>
                                <flux:error :name="'data.'.$id.'.value'"/>
                            </flux:table.cell>
                            <flux:table.cell>
                                {!! $this->getToleranceStatus($item) !!}
                            </flux:table.cell>
                            <flux:table.cell>
                                {{ $data[$id]['device_num'] ?? '' }}
                            </flux:table.cell>
                            <flux:table.cell>
                                @if($data[$id]['device_id'] > 0)
                                    {{ $deviceNames[$data[$id]['device_id']] }}
                                @endif
                            </flux:table.cell>
                            <flux:table.cell wire:text="data[{{ $id }}]['additional_value']">
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="8">
                                Keine Einträge
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>

            <flux:input type="hidden" wire:model="data.{{$id}}.staff_id"/>
            <flux:input type="hidden" wire:model="data.{{$id}}.sample_id"/>
            <flux:input type="hidden" wire:model="data.{{$id}}.unit_id"/>
            <flux:input type="hidden" wire:model="data.{{$id}}.additional_value"/>
            <flux:input type="hidden" wire:model="data.{{$id}}.device_num"/>
            <flux:input type="hidden" wire:model="data.{{$id}}.device_id"/>
            <flux:input type="hidden" wire:model="data.{{$id}}.method_id"/>
            <flux:input type="hidden" wire:model="data.{{$id}}.serialnumber"/>
            <flux:input type="hidden" wire:model="data.{{$id}}.department"/>
            <flux:input type="hidden" wire:model="data.{{$id}}.room_num"/>

            <div class="flex justify-end mt-8">
                <flux:button type="submit" variant="primary">
                    @if($type == 'insert')
                        Resultate anlegen
                    @else
                        Resultate speichern
                    @endif
                </flux:button>
            </div>
        </form>
    @endif
</div>
