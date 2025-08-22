<?php

namespace App\Filament\Resources\AddressResource\RelationManagers;

use Filament\Forms;
use App\Models\Unit;
use Filament\Tables;
use App\Models\Method;
use App\Models\Survey;
use Filament\Forms\Form;
use Filament\Tables\Table;
use App\Models\OneProtocol;
use Filament\Notifications\Notification;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;
use Filament\Forms\Components\Placeholder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Filament\Resources\RelationManagers\RelationManager;

class OneprotocolsRelationManager extends RelationManager
{
    protected static string $relationship = 'Oneprotocols';
    protected static ?string $title = 'Einzel-Protokoll';

    public function form(Form $form): Form
    {
        return $form
            ->columns(4)
            ->schema([

                Forms\Components\TextInput::make('method_id')
                    ->disabled(),
                Placeholder::make('method_info')
                    ->label('Methode')
                    ->columnspan(2)
                    ->content(function ($record) {
                        $number = $record?->method?->number;
                        $sub = $record?->method?->substancede;
                        $instr = $record?->method?->instrumentde;

                        if ($number || $sub || $instr) {
                            $parts = [];

                            if ($number) {
                                $parts[] = "{$number}:";
                            }

                            if ($sub) {
                                $parts[] = $sub;
                            }

                            if ($instr) {
                                $parts[] = $instr;
                            }

                            return implode(' ', [$parts[0] ?? '', implode(', ', array_slice($parts, 1))]);
                        }

                        return 'Nicht verfügbar';
                    }),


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
                
                ->autofocus(),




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

    public function table(Table $table): Table
    {
        return $table
           
->modifyQueryUsing(function (Builder $query) {
            $query
                ->reorder() // evtl. vorhandene Default-Orders entfernen
                ->leftJoin('methods', 'methods.id', '=', 'oneprotocols.method_id')
                ->leftJoin('substances', 'substances.id', '=', 'methods.substance_id')
                ->leftJoin('products', 'products.id', '=', 'substances.product_id')
                ->select('oneprotocols.*') // wichtig: Basismodell-Spalten selektieren
                ->orderBy('products.code')
                ->orderBy('oneprotocols.sample_id')
                ->orderBy('substances.textde');
        })

            ->columns([
                

                Tables\Columns\TextColumn::make('survey_id')
                    ->label('Ringversuch')
                    ->formatStateUsing(function ($state, $record) {
                        $survey = $record->survey;

                        if (!$survey) {
                            return "Unbekannt ($state)";
                        }

                        // Beispiel: quartal + jahr
                        return "{$survey->quarter} - {$survey->year} {$survey->suffix} ({$survey->id})";
                    }),
                Tables\Columns\TextColumn::make('method.substance.product.code')
                    ->searchable(),

                Tables\Columns\TextColumn::make('sample_id')
                    , 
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
                
                
            // SelectFilter::make('survey_id')
            //     ->label('Ringversuch')
            //     ->options(function () {
            //         return Survey::where('status', 1)
            //             ->where('regular', false)
            //             ->orderByRaw('(year * 100 + quarter) DESC')
            //             ->get()
            //             ->mapWithKeys(function ($survey) {
            //                 $suffix = $survey->suffix ? ' ' . $survey->suffix : '';
            //                 // Beispiel: "Q2-2025 B (RV123)"
            //                 $label = "{$survey->quarter}-{$survey->year}{$suffix} (RV{$survey->id})";
            //                 return [$survey->id => $label];
            //             });
            //     })
            //     ->default(function () {
            //         return Survey::where('status', 1)
            //             ->where('regular', false)
            //             ->orderByRaw('(year * 100 + quarter) DESC')
            //             ->value('id');
            //     })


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


->headerActions([
    Tables\Actions\CreateAction::make(),

    Tables\Actions\Action::make('insertMultipleProtocols')
        ->label('B40/B41 einfügen')
        ->icon('heroicon-o-plus-circle')
        ->form([
            Forms\Components\Select::make('survey_id')
                ->label('Ringversuch')
                ->options(function () {
                    return Survey::where('status', 1)
                        ->where('regular', false)
                        ->orderByRaw('(year * 100 + quarter) DESC')
                        ->get()
                        ->mapWithKeys(function ($survey) {
                            $suffix = $survey->suffix ? ' ' . $survey->suffix : '';
                            return [$survey->id => "{$survey->quarter}-{$survey->year}{$suffix} (RV{$survey->id})"];
                        });
                })
                ->default(function (RelationManager $livewire) {
                    return $livewire->getTableFilterState('survey_id')
                        ?? Survey::where('status', 1)
                            ->where('regular', false)
                            ->orderByRaw('(year * 100 + quarter) DESC')
                            ->value('id');
                })
                ->required(),
        ])
        ->action(function (array $data, RelationManager $livewire) {
            $surveyId  = (int) $data['survey_id'];
            $addressId = (int) $livewire->getOwnerRecord()->getKey();

            $methodIds = [2831, 2833, 2835, 2836, 2837, 2838,2843];
            $sampleIds = [1, 2, 3, 4];

            // 1) method_id -> substance_id
            $methodToSubstance = Method::query()
                ->whereIn('id', $methodIds)
                ->pluck('substance_id', 'id'); // [method_id => substance_id]

            // 2) substance_id -> unit_id (sort=1)
            $unitBySubstance = Unit::query()
                ->whereIn('substance_id', $methodToSubstance->values()->filter()->unique())
                ->where('sort', 1)
                ->pluck('id', 'substance_id'); // [substance_id => unit_id]

            // Prüfen, ob für alle method_ids eine unit_id gefunden wurde
            $missingUnitsFor = collect($methodIds)->filter(function ($mid) use ($methodToSubstance, $unitBySubstance) {
                $sid = $methodToSubstance[$mid] ?? null;
                return !$sid || !isset($unitBySubstance[$sid]);
            });

            if ($missingUnitsFor->isNotEmpty()) {
                Notification::make()
                    ->title('Keine unit_id für method_id: ' . $missingUnitsFor->join(', '))
                    ->danger()
                    ->send();
                // Du kannst hier return; setzen, wenn bei fehlender unit abgebrochen werden soll.
                // return;
            }

            $created = 0;

            foreach ($methodIds as $methodId) {
                $substanceId = $methodToSubstance[$methodId] ?? null;
                $unitId = $substanceId ? ($unitBySubstance[$substanceId] ?? null) : null;

                foreach ($sampleIds as $sampleId) {
                    $wasNew = OneProtocol::firstOrCreate(
                        [
                            'survey_id'  => $surveyId,
                            'address_id' => $addressId,
                            'method_id'  => $methodId,
                            'sample_id'  => $sampleId,
                        ],
                        [
                            'unit_id'      => $unitId,   // <-- hier wird die gefundene unit_id gesetzt
                            'device_id'    => null,
                            'device_num'   => null,
                            'Serialnumber' => null,
                            'department'   => null,
                            'room_num'     => null,
                        ]
                    )->wasRecentlyCreated;

                    if ($wasNew) {
                        $created++;
                    }
                }
            }

            Notification::make()
                ->title($created > 0
                    ? "{$created} neue Einträge wurden angelegt."
                    : 'Alle Einträge waren bereits vorhanden – nichts geändert.')
                ->success()
                ->send();

            $livewire->dispatch('refreshTable');
        })
        ->requiresConfirmation(),


            // Eine neue Methode einfügen

            Tables\Actions\Action::make('methoden_hinzufuegen')
                ->label('Methoden manuell hinzufügen')
                ->icon('heroicon-o-plus')
                ->form([
                    Forms\Components\TextInput::make('method_nums')
                        ->label('Methodennummern (max. 20, mit Kommas)')
                        ->placeholder('z. B. 101,202,305')
                        ->required(),

                    Forms\Components\TextInput::make('sample_id')
                        ->label('Probennummer')
                        ->nullable(),


                    Forms\Components\Select::make('device_id')
                        ->label('Zusatzmethode')
                        ->options(\App\Models\Device::orderBy('textde')->pluck('textde', 'id'))
                        ->searchable()
                        ->nullable(),

                    Forms\Components\TextInput::make('device_num')
                        ->label('Gerätenummer')
                        ->nullable(),

                    Forms\Components\Select::make('survey_id')
                        ->label('Startzeitpunkt (Quartal + Jahr)')
                        ->options(
                            Survey::orderByDesc('year')
                                ->orderByDesc('quarter')
                                ->get()
                                ->mapWithKeys(fn($survey) => [
                                    $survey->id => 'Q' . $survey->quarter . ' - ' . $survey->year . $survey->suffix,
                                ])
                        )
                        ->default(
                            fn() => Survey::where('status', 1)->orderByDesc('id')->value('id')
                        )
                        ->required(),
                ])
                ->action(function (array $data, $livewire) {
                    $address = $livewire->ownerRecord;

                    // 1. method_num-Eingabe verarbeiten
                    $methodNums = collect(explode(',', $data['method_nums']))
                        ->map(fn($num) => trim($num))
                        ->filter()
                        ->unique()
                        ->take(20);

                    $methods = Method::whereIn('number', $methodNums)->get();

                    $survey = Survey::findOrFail($data['survey_id']);
                    $deviceId = $data['device_id'] ?? null;
                    $deviceNum = $data['device_num'] ?? null;
                    $surveyId = (int) $data['survey_id'];
                    $sampleId = $data['sample_id'] ?? null;

                    $createdCount = 0;

                    foreach ($methods as $method) {
                        $unitId = Unit::where('substance_id', $method->substance_id)
                            ->where('sort', 1)
                            ->value('id');

                        Oneprotocol::create([
                            'address_id' => $address->id,
                            'method_id' => $method->id,
                            'sample_id' => $sampleId,
                            'unit_id' => $unitId,
                            'survey_id' => $surveyId,
                            'device_id' => $deviceId,
                            'device_num' => $deviceNum,
                        ]);

                        $createdCount++;
                    }

                    // Rückmeldung
                    Notification::make()
                        ->title("{$createdCount} Methoden hinzugefügt")
                        ->success()
                        ->send();

                    // Optional: Hinweis auf nicht gefundene Nummern
                    $foundNums = $methods->pluck('number')->map(fn($n) => (string) $n);
                    $notFound = $methodNums->diff($foundNums);
                    if ($notFound->isNotEmpty()) {
                        Notification::make()
                            ->title('Nicht gefundene Methoden:')
                            ->body($notFound->implode(', '))
                            ->warning()
                            ->send();
                    }
                })
                ->requiresConfirmation()
                ->modalHeading('Methodennummern eingeben')
                ->modalSubmitActionLabel('Hinzufügen'),


])



            ->actions([
                    Tables\Actions\EditAction::make()
                         ->modalHeading('Einzel-Protokoll bearbeiten'),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }
}
