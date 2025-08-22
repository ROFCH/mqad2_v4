<x-filament::widget>
    <x-filament::card>
        <h2 class="text-lg font-bold mb-2">Systeminformationen</h2>
        <ul class="text-sm space-y-1">
            <li><strong>Laravel:</strong> {{ $laravel }}</li>
            <li><strong>Filament:</strong> {{ $filament }}</li>
            <li><strong>PHP:</strong> {{ $php }}</li>
            <li><strong>MySQL:</strong> {{ $mysql }}</li>
            <li><strong>Datenbank:</strong> {{ $database }}</li>
        </ul>
    </x-filament::card>
</x-filament::widget>
