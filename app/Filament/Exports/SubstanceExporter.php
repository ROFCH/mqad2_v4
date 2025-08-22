<?php

namespace App\Filament\Exports;

use App\Models\Substance;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Database\Eloquent\Builder;

class SubstanceExporter extends Exporter
{
    protected static ?string $model = Substance::class;

    public static function query(): Builder
    {
        return static::getModel()::query()
            ->with([
                'units.unitSymbol',
                'method.substance.product',
                'method.substance.translation',
                'products',
            ]);
    }


    public static function getColumns(): array
    {
        return [
            ExportColumn::make('id')
                ->label('ID'),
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

            ExportColumn::make('tolerance')
                    ->label('Toleranz'),
                
            
            ExportColumn::make('type'),
            ExportColumn::make('sort'),
            ExportColumn::make('qualab_id'),
            ExportColumn::make('eval_type_id'),
            ExportColumn::make('limit1'),
            ExportColumn::make('limit2'),
            ExportColumn::make('toleranceabs'),
            ExportColumn::make('ealn'),
            ExportColumn::make('ealn_subcode'),
            ExportColumn::make('publish'),
            ExportColumn::make('remark')
                ->label('Bemerkung'),
            ExportColumn::make('product.code')
                ->label('Probe'),
            ExportColumn::make('zero')
                ->label('Null erlaubt'),
            ExportColumn::make('updated_at'),
            ExportColumn::make('created_at'),

            ExportColumn::make('si_unit')
                ->label('SI-Einheit')
                ->formatStateUsing(function ($record) {
                    $unit = $record->units->firstWhere('sort', 1);
                    return $unit?->unitSymbol?->textde ?? '';
                }),
    
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        $body = 'Your substance export has completed and ' . number_format($export->successful_rows) . ' ' . str('row')->plural($export->successful_rows) . ' exported.';

        if ($failedRowsCount = $export->getFailedRowsCount()) {
            $body .= ' ' . number_format($failedRowsCount) . ' ' . str('row')->plural($failedRowsCount) . ' failed to export.';
        }

        return $body;
    }
}
