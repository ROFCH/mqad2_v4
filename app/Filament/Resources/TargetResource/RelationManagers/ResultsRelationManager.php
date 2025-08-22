<?php

namespace App\Filament\Resources\TargetResource\RelationManagers;

use Filament\Forms;
use Filament\Tables;
use App\Models\Survey;
use Filament\Forms\Form;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use App\Filament\Exports\ResultExporter;
use Filament\Tables\Actions\ExportAction;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Filament\Resources\RelationManagers\RelationManager;

class ResultsRelationManager extends RelationManager
{
    protected static string $relationship = 'results';

    public function form(Form $form): Form
    {
        return $form
            ->schema([



                Forms\Components\Select::make('sample_id')
                    ->label('ProbeNr')
                    ->columnstart(1)
                    ->default(0)
                    ->options(collect(range(0, 9))->mapWithKeys(fn($i) => [$i => (string) $i])->all()),
                

            Forms\Components\Select::make('unit_id')
                ->label('Einheit')
                ->placeholder('')
                ->options(function ($record) {
                    $substanceId = $record?->method?->substance_id;

                    if (!$substanceId) {
                        return [];
                    }

                    return \App\Models\Unit::where('substance_id', $substanceId)
                        ->orderBy('sort')
                        ->get()
                        ->mapWithKeys(fn($unit) => [
                            $unit->id => optional($unit->unitSymbol)?->textde . " ({$unit->id})",
                        ]);
                }),



                Forms\Components\TextInput::make('value')
                    ->label('Wert')
                    ->numeric(),
                Forms\Components\TextInput::make('additional_value')
                    ->numeric(),
                Forms\Components\TextInput::make('device_num')
                    ->label('Gerätenummer')
                    ->maxLength(10),

                Forms\Components\Select::make('device_id')
                    ->label('Zusatzmethode')
                    ->columnSpan(2)
                    ->options(
                        \App\Models\Device::all()->pluck('textde', 'id')->mapWithKeys(
                            fn($text, $id) => [$id => "{$text} ({$id})"]
                        )
                    )
                    ->searchable()
                    ->nullable(),



                Forms\Components\TextInput::make('serialnumber')
                    ->maxLength(10),
                Forms\Components\TextInput::make('department')
                    ->label('Abteilung')
                    ->numeric(),

            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('method_id')
            ->columns([
                
                Tables\Columns\TextColumn::make('address.id')
                    ->label("Teilnehmer")
                    ->sortable(),

                Tables\Columns\TextColumn::make('address_display')
                    ->label('Adresse')
                    ->getStateUsing(function ($record) {
                        $name = trim($record->address->name ?? '');
                        $city = trim($record->address->city ?? '');

                        return $name && $city
                            ? "{$name}, {$city}"
                            : ($name ?: $city ?: '-');
                    }) ,


                Tables\Columns\TextColumn::make('value')
                    ->label("Wert")
                    ->numeric()
                    ->sortable()
                    ->formatStateUsing(fn($state) => number_format($state, 3, '.', '')),



                Tables\Columns\TextColumn::make('unit.unitsymbol.textde')
                    ->label("Einheit"),


                Tables\Columns\TextColumn::make('si_value')
                    ->label('SI-Wert')
                    ->sortable()
                    ->getStateUsing(function ($record) {
                        $value = $record->value ?? 0;

                        // Wenn value negativ ist → nicht umrechnen
                        if ($value < 0) {
                            return $value;
                        }

                        $conversion = $record->unit->conversion ?? 1;

                        return $value * $conversion;
                    })
                    ->formatStateUsing(fn($state) => number_format($state, 3, '.', '')),

                // Tables\Columns\TextColumn::make('target.si_unit_symbol_text')
                //     ->label('SI-Einheit')
                //     ->default('-'),

                Tables\Columns\TextColumn::make('si_unit_symbol_text')
                    ->label('SI-Einheit')
                    ->getStateUsing(fn () => $this->getOwnerRecord()->si_unit_symbol_text ?? '-'),

                Tables\Columns\TextColumn::make('device_id')
                    ->numeric()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('device.textde')
                    ->label("Zusatzmethode")
                    ->sortable(),

            Tables\Columns\TextColumn::make('device_num')
                    ->label("Gerätenummer")
                    ->searchable(),

                Tables\Columns\TextColumn::make('additional_value')
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('serialnumber')
                    ->label('Seriennummer')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('department')
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('staff_id')
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),  
                Tables\Columns\TextColumn::make('survey_id')
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),          
                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),



            ])
            ->defaultSort('value', 'asc')
            
            ->filters([

                Tables\Filters\SelectFilter::make('survey_id')
                        ->label('Ringversuch')
                        ->options(
                            Survey::all()->mapWithKeys(function ($survey) {
                                return [
                                    $survey->id => "{$survey->year} / Q{$survey->quarter}",
                                ];
                            })
                        )
                        ->default(Survey::where('def_survey', true)->value('id'))
                        ->searchable(),

            ])
            ->headerActions([
                Tables\Actions\CreateAction::make(),
                ExportAction::make()->exporter(ResultExporter::class),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }
}
