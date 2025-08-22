<div>
    <div class="space-y-6">

        <form action="#" class="space-y-6 gap-6 flex justify-between" wire:submit="submit">
            <div class="w-1/2">
                <flux:heading size="lg">Teilnehmer / Studie auswählen</flux:heading>
                <flux:text class="mt-2">
                    Bitte eine Teilnehmernummer eingeben und die gewünschte Studie auswählen
                </flux:text>
            </div>
            <div>
                <flux:input wire:model.blur="addressId" placeholder="Teilnehmer auswählen" label="Teilnehmer # eingeben" />
            </div>

        </form>
    </div>
</div>
