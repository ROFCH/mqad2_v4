<?php

namespace App\Filament\Exports;

use App\Models\Sterilizer;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;

class SterilizerExporter extends Exporter
{
    protected static ?string $model = Sterilizer::class;

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('id')
                ->label('ID'),
            ExportColumn::make('address.name'),
            ExportColumn::make('ship_lot'),
            ExportColumn::make('shipping'),
            ExportColumn::make('testing'),
            ExportColumn::make('incubation'),
            ExportColumn::make('strip1'),
            ExportColumn::make('strip2'),
            ExportColumn::make('strip3'),
            ExportColumn::make('strip4'),
            ExportColumn::make('striptk'),
            ExportColumn::make('inc_lot'),
            ExportColumn::make('sterilizer'),
            ExportColumn::make('type'),
            ExportColumn::make('conditions'),
            ExportColumn::make('year'),
            ExportColumn::make('created_at'),
            ExportColumn::make('updated_at'),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        $body = 'Your sterilizer export has completed and ' . number_format($export->successful_rows) . ' ' . str('row')->plural($export->successful_rows) . ' exported.';

        if ($failedRowsCount = $export->getFailedRowsCount()) {
            $body .= ' ' . number_format($failedRowsCount) . ' ' . str('row')->plural($failedRowsCount) . ' failed to export.';
        }

        return $body;
    }
}
