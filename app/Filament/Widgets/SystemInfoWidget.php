<?php
namespace App\Filament\Widgets;

use Filament\Widgets\Widget;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;

class SystemInfoWidget extends Widget
{
    protected static string $view = 'filament.widgets.system-info-widget';

    protected int|string|array $columnSpan = 'full';
    protected static ?int $sort = 20;

protected function getViewData(): array
{
    return [
        'laravel' => \Illuminate\Foundation\Application::VERSION,
        'php' => PHP_VERSION,
        'mysql' => DB::selectOne('select version() as version')->version ?? 'unbekannt',
        'database' => DB::getDatabaseName(),
        'filament' => $this->getFilamentVersion(),
    ];
}

    protected function getFilamentVersion(): string
    {
        $lockPath = base_path('composer.lock');

        if (!file_exists($lockPath)) {
            return 'unbekannt';
        }

        $lock = json_decode(file_get_contents($lockPath), true);

        foreach ($lock['packages'] as $package) {
            if ($package['name'] === 'filament/filament') {
                return $package['version'];
            }
        }

        return 'unbekannt';
    }
}