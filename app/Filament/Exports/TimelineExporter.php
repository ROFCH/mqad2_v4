<?php

namespace App\Filament\Exports;

use App\Models\Timeline;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\ExportColumn;
use Illuminate\Database\Eloquent\Builder;
use Filament\Actions\Exports\Models\Export;


class TimelineExporter extends Exporter 
{
    protected static ?string $model = Timeline::class;


    protected static ?string $title = 'Verlauf Exporter';


    public static function query(): Builder
    {
        return static::getModel()::query()
            ->with('address');
    }

    public static function getColumns(): array
    {
        return [
            
            ExportColumn::make('address.id')->label('Adresse ID'),
            ExportColumn::make('address.name')->label('Adresse Name'),

            ExportColumn::make('title')->label('Titel'),

            ExportColumn::make('text')->label('Beschreibung'),

            ExportColumn::make('remark'),

            ExportColumn::make('user'),

            ExportColumn::make('created_at')->label('Erstellt am'),
            ExportColumn::make('updated_at')->label('Aktualisiert am'),

            ExportColumn::make('survey_display')
                ->label('Quartal/Jahr')
                ->formatStateUsing(function ($record) {
                    if (!$record->survey) return '';
                    return "Q{$record->survey->quarter} – {$record->survey->year} ({$record->survey->id})";
                }),

            


        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        $body = 'Your timeline export has completed and ' . number_format($export->successful_rows) . ' ' . str('row')->plural($export->successful_rows) . ' exported.';

        if ($failedRowsCount = $export->getFailedRowsCount()) {
            $body .= ' ' . number_format($failedRowsCount) . ' ' . str('row')->plural($failedRowsCount) . ' failed to export.';
        }

        return $body;
    }
}
