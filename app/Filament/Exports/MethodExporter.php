<?php

namespace App\Filament\Exports;

use App\Models\Method;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Database\Eloquent\Builder;

class MethodExporter extends Exporter
{
    protected static ?string $model = Method::class;

    // sortierung läuft leider nicht so. Man muss in der Resurce die Sortierung machen    
    public static function modifyQuery(Builder $query): Builder
    {
        return $query
            ->join('substances', 'methods.substance_id', '=', 'substances.id')
            ->join('products', 'substances.product_id', '=', 'products.id')
            ->orderBy('products.code')
            ->orderBy('methods.number')
            ->select('methods.*')
            ->with(['substance.product', 'substance', 'instrument']);
    }

    public static function getColumns(): array
    {
        return [
            
            ExportColumn::make('product_code')
    ->label('Produkt-Code')
    ->formatStateUsing(function ($record) {
        return $record->substance?->product?->code ?? '';
    }),
            ExportColumn::make('id')
                ->label('ID'),
            ExportColumn::make('number'),
            ExportColumn::make('substance.id'),
            ExportColumn::make('substance.textde')
                ->label('Substanz (Text DE)'),
            ExportColumn::make('instrument.id'),
            ExportColumn::make('instrument.textde')
                ->label('Instrument (Text DE)'),
            
            ExportColumn::make('sort_protocol'),
            ExportColumn::make('updated_at'),
            ExportColumn::make('created_at'),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        $body = 'Your method export has completed and ' . number_format($export->successful_rows) . ' ' . str('row')->plural($export->successful_rows) . ' exported.';

        if ($failedRowsCount = $export->getFailedRowsCount()) {
            $body .= ' ' . number_format($failedRowsCount) . ' ' . str('row')->plural($failedRowsCount) . ' failed to export.';
        }

        return $body;
    }
}
