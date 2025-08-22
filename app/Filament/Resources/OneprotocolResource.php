<?php

namespace App\Filament\Resources;

use Filament\Forms;
use App\Models\Unit;
use Filament\Tables;
use App\Models\Method;
use App\Models\Survey;
use Filament\Forms\Get;
use Filament\Forms\Form;
use Filament\Tables\Table;
use App\Models\Oneprotocol;
use Forms\Components\Select;
use Filament\Resources\Resource;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;
use Filament\Forms\Components\Placeholder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use App\Filament\Resources\OneprotocolResource\Pages;
use App\Filament\Resources\OneprotocolResource\RelationManagers;

class OneprotocolResource extends Resource
{
    protected static ?string $model = Oneprotocol::class;

    
    protected static ?string $navigationIcon = 'heroicon-o-circle-stack';
    protected static ?string $navigationGroup = 'Daten zur Adresse';
    protected static ?string $navigationLabel = 'Einmal-Protokolle';

    protected static ?string $pluralModelLabel = 'Einmal-Protokolle';
    protected static ?string $modelLabel = 'Einmal-Protokoll';



    public static function form(Form $form): Form
    {
        return $form
            ->schema([

               Forms\Components\Select::make('method_id')
                            ->label('Methode')
                            ->columnSpan(2)
                            ->options(
                                \App\Models\Method::query()
                                    ->with(['substance.product', 'instrument'])
                                    ->get()
                                    ->sortBy([
                                        fn($a, $b) => strcmp($a->substance?->product?->code ?? '', $b->substance?->product?->code ?? ''),
                                        fn($a, $b) => strcmp($a->substance?->textde ?? '', $b->substance?->textde ?? ''),
                                        fn($a, $b) => strcmp($a->instrument?->textde ?? '', $b->instrument?->textde ?? ''),
                                    ])
                                    ->mapWithKeys(function ($method) {
                                        $productCode = $method->substance?->product?->code ?? '–';
                                        $substanceText = $method->substance?->textde ?? '–';
                                        $instrumentText = $method->instrument?->textde ?? '–';
                                        $label = "{$productCode}: {$substanceText}, {$instrumentText} ({$method->number})";
                                        return [$method->id => $label];
                                    })
                            )
                            ->searchable()
                            ->reactive()
                            ->afterStateUpdated(fn(callable $set) => $set('unit_id', null)),



            Forms\Components\Select::make('survey_id')
                ->columnstart(1)
                ->relationship('survey', 'id')
                ->options(function () {
                    return Survey::where('status', 1)
                        ->where('regular', false)
                        ->orderByRaw('(year * 100 + quarter) DESC')
                        ->get()
                        ->mapWithKeys(function ($survey) {
                            $suffix = $survey->suffix ? ' ' . $survey->suffix : '';
                            // Beispiel: "Q2-2025 B (RV123)"
                            $label = "{$survey->quarter}-{$survey->year}{$suffix} (RV{$survey->id})";
                            return [$survey->id => $label];
                        });
                })
                ->default(function () {
                    return Survey::where('status', 1)
                        ->where('regular', false)
                        ->orderByRaw('(year * 100 + quarter) DESC')
                        ->value('id');
                }),


            Forms\Components\Select::make('sample_id')
                ->label('ProbeNr')
                ->columnstart(1)
                ->default(0)
                ->options(collect(range(0, 9))->mapWithKeys(fn($i) => [$i => (string) $i])->all())
                ,



                Forms\Components\TextInput::make('address_id')
                    ->numeric()
                    ->default(null),

                Forms\Components\TextInput::make('sample_id')
                    ->numeric()
                    ->default(null),


// Forms\Components\Select::make('unit_id')
//     ->label('Einheit')
//     ->required()
//     ->searchable()
//     ->reactive()
//     // solange keine Methode vorhanden ist, deaktivieren
//     ->disabled(fn (Get $get, $record) => blank($get('method_id') ?? $record?->method_id))
//     ->options(function (Get $get, $record) {
//         // method_id bevorzugt aus dem Form-State, sonst vom Record
//         $methodId = $get('method_id') ?? $record?->method_id;
//         if (!$methodId) {
//             return [];
//         }

//         // substance_id der Methode ermitteln
//         $substanceId = Method::whereKey($methodId)->value('substance_id');
//         if (!$substanceId) {
//             return [];
//         }

//         // Optionen mit JOIN holen (kein Lazy Loading nötig)
//         return Unit::query()
//             ->where('units.substance_id', $substanceId)
//             ->leftJoin('unit_symbols', 'unit_symbols.id', '=', 'units.unit_symbol_id')
//             ->orderBy('units.sort')
//             ->get(['units.id', 'unit_symbols.textde', 'units.conversion'])
//             ->mapWithKeys(fn ($u) => [
//                 $u->id => trim(($u->textde ?? '') . (isset($u->conversion) ? " ({$u->conversion})" : '')),
//             ])
//             ->all();
//     })
//     // falls Formular/Record geladen wird und noch kein Wert gesetzt ist → Default: sort = 1
//     ->afterStateHydrated(function (callable $set, Get $get, $record, $state) {
//         if (filled($state)) {
//             return;
//         }

//         $methodId = $get('method_id') ?? $record?->method_id;
//         if (!$methodId) {
//             return;
//         }

//         $substanceId = Method::whereKey($methodId)->value('substance_id');
//         if (!$substanceId) {
//             return;
//         }

//         $defaultUnitId = Unit::query()
//             ->where('substance_id', $substanceId)
//             ->where('sort', 1)
//             ->value('id');

//         if ($defaultUnitId) {
//             $set('unit_id', $defaultUnitId);
//         }
//     }),

                      Forms\Components\Select::make('unit_id')
    ->label('Einheit')
    ->searchable()
    ->reactive()
    ->disabled(fn (Get $get, $record) => blank($get('method_id') ?? $record?->method_id))
    ->options(function (Get $get, $record) {
        $methodId = $get('method_id') ?? $record?->method_id;
        if (!$methodId) return [];

        $substanceId = Method::whereKey($methodId)->value('substance_id');
        if (!$substanceId) return [];

        return Unit::query()
            ->where('units.substance_id', $substanceId)
            ->leftJoin('unit_symbols', 'unit_symbols.id', '=', 'units.unit_symbol_id')
            ->orderBy('units.sort')
            ->get(['units.id', 'unit_symbols.textde', 'units.conversion'])
            ->mapWithKeys(fn ($u) => [
                $u->id => trim(($u->textde ?? '') . (isset($u->conversion) ? " ({$u->conversion})" : '')),
            ])
            ->all();
    })
    // Default = Einheit mit sort = 1 (nur setzen, wenn noch nichts gewählt ist)
    ->afterStateHydrated(function (callable $set, Get $get, $record, $state) {
        if (filled($state)) return;

        $methodId = $get('method_id') ?? $record?->method_id;
        if (!$methodId) return;

        $substanceId = Method::whereKey($methodId)->value('substance_id');
        if (!$substanceId) return;

        $defaultUnitId = Unit::query()
            ->where('substance_id', $substanceId)
            ->where('sort', 1)
            ->value('id');

        if ($defaultUnitId) {
            $set('unit_id', $defaultUnitId);
        }
    })
    ->nullable(),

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

                Forms\Components\TextInput::make('device_num')
                    ->maxLength(50)
                    ->default(null),
                Forms\Components\TextInput::make('Serialnumber')
                    ->maxLength(50)
                    ->default(null),
                Forms\Components\TextInput::make('department')
                    ->numeric()
                    ->default(null),
                Forms\Components\TextInput::make('room_num')
                    ->maxLength(50)
                    ->default(null),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                // Tables\Columns\TextColumn::make('survey_id')
                //     ->label('Ringversuch')
                //     ->formatStateUsing(function ($state, $record) {
                //         $survey = $record->survey;

                //         if (!$survey) {
                //             return "Unbekannt ($state)";
                //         }

                //         // Beispiel: quartal + jahr
                //         return "{$survey->quarter} - {$survey->year} {$survey->suffix} ({$survey->id})";
                //     }),
                Tables\Columns\TextColumn::make('address_id')
                    ->sortable()
                    ->searchable(),

                Tables\Columns\TextColumn::make('method.substance.product.code')
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('sample_id')
                    ->sortable(),    

                Tables\Columns\TextColumn::make('method.number')
                    ->sortable()
                    ->searchable(),    
                Tables\Columns\TextColumn::make('method.substance.textde')
                    ->sortable(),
                Tables\Columns\TextColumn::make('method.instrument.textde')
                    ->sortable(),    
                Tables\Columns\TextColumn::make('unit.unitSymbol.textde'),
                Tables\Columns\TextColumn::make('device.textde'),
                Tables\Columns\TextColumn::make('device_num')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('Serialnumber')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('department')
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])


            ->filters([

                SelectFilter::make('survey_id')
                            ->label('Ringversuch')
                            // Optionen dynamisch laden
                            ->options(function () {
                                return Survey::query()
                                    ->where('status', 1)
                                    ->where('regular', 0)
                                    ->orderByDesc('year')
                                    ->orderByDesc('quarter')
                                    ->orderByRaw('suffix IS NOT NULL') 
                                    ->orderByDesc('suffix')
                                    ->select('id')
                                    ->selectRaw("CONCAT(year, '-', quarter, ' ', COALESCE(suffix, ''), ' (', id, ')') as label")
                                    ->pluck('label', 'id')     
                                    ->toArray();
                            })
                            // erstes (höchstes) Element als Default
                            ->default(function () {
                                return Survey::query()
                                    ->where('status', 1)
                                    ->where('regular', 0)
                                    ->orderByDesc('year')
                                    ->orderByDesc('quarter')
                                    ->orderByRaw('suffix IS NOT NULL') 
                                    ->orderByDesc('suffix')
                                    ->value('id'); 
                            })
                            
                            ->preload()
                            ->placeholder('Alle'), 


            ])


            ->actions([
                //Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListOneprotocols::route('/'),
            //'create' => Pages\CreateOneprotocol::route('/create'),
            //'edit' => Pages\EditOneprotocol::route('/{record}/edit'),
        ];
    }
}
