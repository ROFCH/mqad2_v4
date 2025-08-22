<?php

namespace App\Filament\Exports;

use App\Models\Instrument;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;

class InstrumentExporter extends Exporter
{
    protected static ?string $model = Instrument::class;

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('id')
                ->label('ID'),
            ExportColumn::make('textde')
                ->label('Text intern'),
            ExportColumn::make('translation.id')
                ->label('Übersetzung ID'),
            ExportColumn::make('translation.de')
                ->label('Übersetzung (DE)'),
            ExportColumn::make('translation.fr')
                ->label('Übersetzung (FR)'),
            ExportColumn::make('translation.it')
                ->label('Übersetzung (IT)'),
            ExportColumn::make('translation.en')
                ->label('Übersetzung (EN)'),           
            ExportColumn::make('updated_at')
                ->label('Aktualisiert am'),
            ExportColumn::make('created_at')
                ->label('Erstellt am'),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        $body = 'Your instrument export has completed and ' . number_format($export->successful_rows) . ' ' . str('row')->plural($export->successful_rows) . ' exported.';

        if ($failedRowsCount = $export->getFailedRowsCount()) {
            $body .= ' ' . number_format($failedRowsCount) . ' ' . str('row')->plural($failedRowsCount) . ' failed to export.';
        }

        return $body;
    }
}
