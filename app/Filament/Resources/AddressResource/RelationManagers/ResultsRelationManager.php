<?php

namespace App\Filament\Resources\AddressResource\RelationManagers;

use Filament\Forms;
use App\Models\Unit;
use Filament\Tables;
use App\Models\Staff;
use App\Models\Method;
use App\Models\Result;
use App\Models\Survey;
use App\Models\Target;
use Filament\Forms\Get;
use Filament\Forms\Form;
use Filament\Tables\Table;

use App\Models\Subscription;
use Illuminate\Support\Facades\DB;

use Filament\Forms\Components\Grid;
use Filament\Tables\Actions\Action;
use Filament\Tables\Filters\Filter;
use Filament\Forms\Components\Select;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Eloquent\Model;

use App\Filament\Exports\ResultExporter;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Filters\SelectFilter;

use Illuminate\Database\Eloquent\Builder;

use App\Filament\Exports\Results2Exporter;
use Filament\Forms\Components\Placeholder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Filament\Resources\RelationManagers\RelationManager;

use Filament\Tables\Columns\BadgeColumn;


class ResultsRelationManager extends RelationManager
{
    protected static string $relationship = 'Results';
    protected static ?string $title = 'Resultate';



public function form(Form $form): Form
{
    return $form
        ->columns(4)
        ->schema([


                Forms\Components\TextInput::make('method_id')
                    ->disabled(),


                Placeholder::make('method_info')
                    ->label('Methode')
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


                Forms\Components\Select::make('device_id')
                ->label('Zusatzmethode')
                ->columnSpan(2)
                ->options(
                    \App\Models\Device::all()->pluck('textde', 'id')->mapWithKeys(
                        fn ($text, $id) => [$id => "{$text} ({$id})"]
                    )
                )
                ->searchable()
                ->nullable(),


                Forms\Components\Select::make('sample_id')
                    ->label('ProbeNr')

                    ->default(0)
                    ->options(collect(range(0, 9))->mapWithKeys(fn ($i) => [$i => (string) $i])->all()),


                Select::make('unit_id')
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
                            ->mapWithKeys(fn ($unit) => [
                                $unit->id => optional($unit->unitSymbol)?->textde . " ({$unit->id})",
                            ]);
                    })

                    // ->default(function (callable $get) {
                    //     $methodId = $get('method_id');
                    //     $method = \App\Models\Method::find($methodId);
                    //     $substanceId = $method?->substance_id;

                    //     return \App\Models\Unit::where('substance_id', $substanceId)
                    //         ->orderBy('sort')
                    //         ->value('id'); // 👈 liefert nur die ID des ersten Treffers
                    // })



                    ->nullable(),






                Forms\Components\TextInput::make('device_num')
                    ->columnStart(1)
                    ->label('Gerätenummer')
                    ->maxLength(10)
                    ,
                Forms\Components\TextInput::make('Serialnumber')
                    ->label('Seriennummer')
                    ->maxLength(10),
                Forms\Components\TextInput::make('department')
                    ->label('Abteilung')
                    ->numeric(),
                Forms\Components\TextInput::make('room_num')
                    ->label('Zimmernr')
                    ->nullable() ,

                Select::make('staff_id')
                    ->label('Mitarbeiter')
                    ->searchable()
                    ->nullable()
                    ->default(0)
                    ->options(function ($record) {
                        $addressId = $record?->address_id;

                        if (!$addressId) {
                            return [];
                        }

                        return Staff::where('address_id', $addressId)
                            ->orderBy('surname')
                            ->get()
                            ->mapWithKeys(fn ($staff) => [
                                $staff->id => "{$staff->id} - {$staff->surname} {$staff->name}",
                            ]);
                    }),



            Forms\Components\TextInput::make('value')
                ->label('Wert')
                ->numeric()
                ->reactive()
                ->nullable(),

            // Forms\Components\Placeholder::make('tolerance_comment')
            //     ->label('Toleranzprüfung')
            //     ->content(function (callable $get) {
            //         $value = $get('value');
            //         $methodId = $get('method_id');
            //         $sampleId = $get('sample_id');
            //         $surveyId = $get('survey_id');

            //         if (!is_numeric($value) || !$methodId || !$sampleId || !$surveyId) {
            //             return '⚠️ Unvollständige Angaben';
            //         }

            //         $target = \App\Models\Target::where('method_id', $methodId)
            //             ->where('sample_id', $sampleId)
            //             ->where('survey_id', $surveyId)
            //             ->first();

            //         if (!$target) {
            //             return '⚠️ Kein Zielwert gefunden';
            //         }

            //         $mean = $target->mean;
            //         $tolerance = $target->effective_toleranceabs;

            //         if (!is_numeric($mean) || !is_numeric($tolerance)) {
            //             return '⚠️ Ungültige Zielwertdaten';
            //         }

            //         $diff = abs($value - $mean);

            //         return $diff <= $tolerance
            //             ? '✅ Innerhalb der Toleranz'
            //             : "❌ Abweichung: {$diff} > Toleranz: {$tolerance}";
            //     }),


            Forms\Components\TextInput::make('additional_value')
                ->label("Zusatzwert (mm)"),


        ]);
}


    public function table(Table $table): Table
    {
        return $table


            ->defaultSort(function (Builder $query): Builder {
                return $query
                    ->join('methods', 'results.method_id', '=', 'methods.id')
                    ->join('substances', 'methods.substance_id', '=', 'substances.id')
                    ->join('products', 'substances.product_id', '=', 'products.id')
                    ->leftJoin('instruments', 'methods.instrument_id', '=', 'instruments.id')
                    ->orderBy('products.code')
                    ->orderBy('results.staff_id')
                    ->orderBy('results.sample_id')
                    ->orderBy('results.device_num')
                    ->orderBy('substances.sort')
                    ->orderBy('substances.textde')
                    ->orderBy('methods.sort_protocol')
                    ->orderBy('instruments.textde')
                    ->select('results.*');
            })




            ->recordTitleAttribute('address_id')
            ->columns([

            Tables\Columns\TextColumn::make('method.id')
                ->toggleable(isToggledHiddenByDefault: true),
            Tables\Columns\TextColumn::make('method.substance.product.code')
                ->label('Probe')
                ->sortable()
                ->searchable(),
            Tables\Columns\TextColumn::make('sample_id')
                ->label('Probe'),
            Tables\Columns\TextColumn::make('method.substance.textde')
                ->label('Substanz')
                ->searchable()
                ->sortable(),
            Tables\Columns\TextColumn::make('method.instrument.textde')
                ->label('Gerät')
                ->sortable(),
                Tables\Columns\TextColumn::make('method.number')
                ->sortable(),

Tables\Columns\TextInputColumn::make('value')
    ->label('Wert')

->extraInputAttributes([
    'x-on:focus' => <<<'JS'
        event.target.style.backgroundColor = '#d1fae5';
        event.target.style.color = '#065f46';
        event.target.style.border = '1px solid #10b981';
    JS,
    'x-on:blur' => <<<'JS'
        event.target.style.backgroundColor = '';
        event.target.style.color = '';
        event.target.style.border = '';
    JS,
])


    ->extraAttributes([


        'x-on:focus' => 'setTimeout(() => event.target.select(), 10)',

        'x-on:keydown.enter' => <<<'JS'
            const inputs = Array.from(document.querySelectorAll('input[x-model="state"]'));
            const index = inputs.indexOf(event.target);

            if (index !== -1 && index + 1 < inputs.length) {
                // Normale Navigation
                event.preventDefault();
                event.stopImmediatePropagation();
                inputs[index + 1].focus();
                setTimeout(() => inputs[index + 1].select(), 10);
            } else if (index === inputs.length - 1) {
                // Letztes Feld: Seite wechseln
                event.preventDefault();
                event.stopImmediatePropagation();

                const nextBtn = document.querySelector('button[aria-label="Nächste"]');
                if (nextBtn) {
                    nextBtn.click();

                    let attempts = 0;
                    const maxAttempts = 20;

                    const waitForInput = setInterval(() => {
                        const newInputs = Array.from(document.querySelectorAll('input[x-model="state"]'));

                        if (newInputs.length > 0) {
                            const first = newInputs[0];
                            first.focus();
                            setTimeout(() => first.select(), 10);
                            clearInterval(waitForInput);
                        }

                        if (++attempts > maxAttempts) {
                            clearInterval(waitForInput);
                        }
                    }, 100);
                }
            }
        JS,

        'x-on:keydown.arrow-down' => <<<'JS'
            const inputs = Array.from(document.querySelectorAll('input[x-model="state"]'));
            const index = inputs.indexOf(event.target);

            if (index !== -1 && index + 1 < inputs.length) {
                event.preventDefault();
                event.stopImmediatePropagation();
                inputs[index + 1].focus();
                setTimeout(() => inputs[index + 1].select(), 10);
            } else if (index === inputs.length - 1) {
                event.preventDefault();
                event.stopImmediatePropagation();

                const nextBtn = document.querySelector('button[aria-label="Nächste"]');
                if (nextBtn) {
                    nextBtn.click();

                    let attempts = 0;
                    const maxAttempts = 20;

                    const waitForInput = setInterval(() => {
                        const newInputs = Array.from(document.querySelectorAll('input[x-model="state"]'));

                        if (newInputs.length > 0) {
                            const first = newInputs[0];
                            first.focus();
                            setTimeout(() => first.select(), 10);
                            clearInterval(waitForInput);
                        }

                        if (++attempts > maxAttempts) {
                            clearInterval(waitForInput);
                        }
                    }, 100);
                }
            }
        JS,

        'x-on:keydown.arrow-up' => <<<'JS'
            const inputs = Array.from(document.querySelectorAll('input[x-model="state"]'));
            const index = inputs.indexOf(event.target);

            if (index > 0) {
                event.preventDefault();
                event.stopImmediatePropagation();
                inputs[index - 1].focus();
                setTimeout(() => inputs[index - 1].select(), 10);
            }
        JS,
        ]),

            TextColumn::make('converted_mean')
                ->label('Mean (umgerechnet)')
                ->state(fn($record) => number_format($record->converted_mean, 3)),


            BadgeColumn::make('r_converted')
                ->label('r (umgerechnet)')
                ->getStateUsing(fn ($record) => $record->r_converted)
                ->formatStateUsing(fn ($state) => is_null($state) ? '–' : number_format($state, 2))
                ->color(fn ($state) => match (true) {
                    is_null($state) => 'secondary', // grau
                    abs($state) <= 2 => 'success',   // grün
                    abs($state) > 2 => 'danger',     // rot
                }),

            Tables\Columns\TextColumn::make('unit.unitsymbol.textde')
                ->label('Einheit'),

            Tables\Columns\TextColumn::make('additional_value')
                ->numeric()
                ->toggleable(isToggledHiddenByDefault: true),
            Tables\Columns\TextColumn::make('device_num')
                ->label('Gerätenummer')
                ->searchable(),
            Tables\Columns\TextColumn::make('device.textde')
                ->label('Zusatzmethode'),
            Tables\Columns\TextColumn::make('device_id')
            ->toggleable(isToggledHiddenByDefault: true),
            Tables\Columns\TextColumn::make('serialnumber')
                ->toggleable(isToggledHiddenByDefault: true),
            Tables\Columns\TextColumn::make('department')
                ->toggleable(isToggledHiddenByDefault: true),
            Tables\Columns\TextColumn::make('updated_at')
                ->dateTime()
                ->sortable()
                ->toggleable(isToggledHiddenByDefault: true),
            Tables\Columns\TextColumn::make('created_at')
                ->dateTime()
                ->sortable()
                ->toggleable(isToggledHiddenByDefault: true),
            Tables\Columns\TextColumn::make('year')
                ->toggleable(isToggledHiddenByDefault: true),
            Tables\Columns\TextColumn::make('quarter')
                 ->toggleable(isToggledHiddenByDefault: true),

            Tables\Columns\TextColumn::make('staff_id')
                ->label('Mitarbeiternummer')
                ->toggleable(isToggledHiddenByDefault: true),
            Tables\Columns\TextColumn::make('staff.surname')
                ->label('Mitarbeiter Vorname')
                ->toggleable(isToggledHiddenByDefault: true),
            Tables\Columns\TextColumn::make('staff.name')
                ->label('Mitarbeiter Nachname')
                 ->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('survey_id')
                ->hidden(),


            ])
            // ->defaultSort('survey_id', 'desc')
            // ->defaultSort('address_id', 'asc')


            ->filters([



SelectFilter::make('survey_id')
            ->label('Ringversuch')
            // Optionen dynamisch laden
            ->options(function () {
                return Survey::query()
                    ->where('status', 1)
                    //->where('regular', 0)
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
                    //->where('regular', 0)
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


           // Neuen Eintrag erstellen
            Action::make('createResultEntry')
                ->label('Neuen Eintrag')

                ->icon('heroicon-m-plus')
                ->form([
                    Grid::make(4)->schema([

Select::make('method_id')
    ->label('Methode')
    ->columnSpan(2)
    ->options(
        \App\Models\Method::query()
            ->with('substance') // Eager Loading
            ->with('instrument')
            ->orderBy('number')
            ->get()
            ->mapWithKeys(function ($method) {
                $label = "{$method->number}: {$method->substance->textde}, {$method->instrument->textde}";
                return [$method->id => $label];
            })
    )
    ->searchable()
    ->reactive()
    ->required()
    ->afterStateUpdated(fn (callable $set) => $set('unit_id', null)),

                        Select::make('device_id')
                            ->label('Zusatzmethode')
                            ->columnSpan(2)
                            ->options(
                                \App\Models\Device::query()
                                    ->orderBy('textde')
                                    ->get()
                                    ->mapWithKeys(fn ($device) => [
                                        $device->id => "{$device->textde} ({$device->id})",
                                    ])
                            )
                            ->searchable()
                            ->nullable(),

                        TextInput::make('sample_id')
                            ->label('Probennummer')
                            ->columnStart(1)
                            ->numeric()
                            ->default(0)
                            ->step(1),

                        Select::make('unit_id')
                            ->label('Einheit')
                            ->options(function (callable $get) {
                                $methodId = $get('method_id');
                                if (!$methodId) return [];

                                $method = \App\Models\Method::find($methodId);
                                $substanceId = $method?->substance_id;

                                if (!$substanceId) {
                                    return ['null' => 'Keine Substanz'];
                                }

                                return \App\Models\Unit::where('substance_id', $substanceId)
                                    ->with('unitSymbol')
                                    ->orderBy('sort')
                                    ->get()
                                    ->mapWithKeys(fn ($unit) => [
                                        $unit->id => optional($unit->unitSymbol)?->textde . " ({$unit->id})",
                                    ]);
                            })
                            ->reactive()
                            ->nullable(),

                        TextInput::make('device_num')
                            ->columnStart(1)
                            ->label('Gerätenummer')
                            ->maxLength(10),

                        TextInput::make('Serialnumber')
                            ->label('Seriennummer')
                            ->maxLength(10),

                        TextInput::make('department')
                            ->label('Abteilung')
                            ->numeric(),

                        TextInput::make('room_num')
                            ->label('Zimmernr')
                            ->nullable(),

                        TextInput::make('value')
                            ->label('Wert')
                            ->numeric()
                            ->nullable()
                            ->columnSpan(2),

                        TextInput::make('additional_value')
                            ->label('Zusatzwert')
                            ->numeric()
                            ->nullable()
                            ->columnSpan(2),
                    ]),
                ])
                ->color('success')


                ->action(function (array $data, $livewire) {
                    $addressId = $livewire->ownerRecord->id;
                    $surveyId = $livewire->tableFilters['survey_id']['value'] ?? null;

                    if (! $surveyId) {
                        Notification::make()
                            ->title('Kein Ringversuch ausgewählt')
                            ->danger()
                            ->send();
                        return;
                    }

                    $survey = DB::table('surveys')
                        ->where('id', $surveyId)
                        ->select('year', 'quarter')
                        ->first();

                    if (! $survey) {
                        Notification::make()
                            ->title('Ringversuch nicht gefunden')
                            ->danger()
                            ->send();
                        return;
                    }


                    $unitId=$data['unit_id'];
                    if (empty($unitId) && ! empty($data['method_id'])) {
                        $substanceId = \App\Models\Method::query()
                            ->whereKey($data['method_id'])
                            ->value('substance_id');

                        if ($substanceId) {
                            $unitId = \App\Models\Unit::query()
                                ->where('substance_id', $substanceId)
                                ->orderBy('sort')
                                ->value('id'); // nimmt direkt die id der ersten Unit (sort=1)
                        }
                    }


                    DB::table('results')->insert([
                        'address_id'       => $addressId,
                        'survey_id'        => $surveyId,
                        'method_id'        => $data['method_id'],
                        'unit_id'          => $unitId,
                        'device_id'        => $data['device_id'] == 0 ? null : $data['device_id'],
                        'device_num'       => $data['device_num'],
                        'serialnumber'     => $data['Serialnumber'],
                        'department'       => $data['department'],
                        'room_num'         => $data['room_num'],
                        'sample_id'        => $data['sample_id'],
                        'value'            => $data['value'],
                        'additional_value' => $data['additional_value'],
                        'year'             => $survey->year,
                        'quarter'          => $survey->quarter,
                        'created_at'       => now(),
                        'updated_at'       => now(),
                    ]);

                    Notification::make()
                        ->title('Eintrag erstellt')
                        ->body('Der Ergebnis-Eintrag wurde erfolgreich gespeichert.')
                        ->success()
                        ->send();
                }),

                // Neuen Eintrag erstellen

            // Fast edit
            Action::make('fast')
                ->label('Schnelleingabe')
                ->icon('heroicon-o-forward')
                ->openUrlInNewTab(true)
                ->url(function ($livewire) {
                    $addressId = $livewire->ownerRecord->id;
                    $surveyId = $livewire->tableFilters['survey_id']['value'] ?? null;
                    if ($addressId !== null && $surveyId !== null) {
                        return route('fast-entry', ['address_id' => $addressId]);
                    }
                    return '#';
                }),


            // B09 einfügen Action



            Action::make('Add B09')
                    ->label('B09 einfügen')
                    ->form([
                            Forms\Components\Checkbox::make('force')
                                ->label('Einfügen auch wenn bereits B09 Einträge vorhanden sind.')
                                ->default(false),
                            Forms\Components\Checkbox::make('force_without_order')
                                ->label('Einfügen, auch wenn B09 nicht bestellt wurde.')
                                ->default(false),

                        ])
                    ->action(function (array $data, $livewire) {

                        $address = $livewire->ownerRecord;
                        $surveyId = $livewire->tableFilters['survey_id']['value'] ?? null;

                        if (!$surveyId) {
                            Notification::make()
                                ->title('Fehler')
                                ->body('Bitte wähle zuerst einen Survey aus.')
                                ->danger()
                                ->send();
                            return;
                        }

                        $survey = Survey::find($surveyId);
                        if (!$survey) {
                            Notification::make()
                                ->title('Fehler')
                                ->body('Survey konnte nicht gefunden werden.')
                                ->danger()
                                ->send();
                            return;
                        }

                        $year = $survey->year;
                        $quarter = $survey->quarter;
                        $current = $year * 10 + $quarter;

                        // B09 Methoden-ID Liste holen
                        $methodIds = Method::where('protocol', 1)
                            ->whereHas('substance', fn($q) => $q->where('product_id', 69))
                            ->pluck('id');

                        // Prüfen, ob es bereits Resultate mit diesen Methoden + diesem Survey gibt
                        $existingCount = $address->results()
                            ->whereIn('method_id', $methodIds)
                            ->where('survey_id', $surveyId)
                            ->count();

                        if ($existingCount > 0 && empty($data['force'])) {
                            Notification::make()
                                ->title('Achtung')
                                ->body("Es existieren bereits {$existingCount} B09-Ergebnisse. Wiederhole die Aktion mit Haken, um fortzufahren.")
                                ->warning()
                                ->send();
                            return;
                        }


                        // Prüfen, ob B09 (product_id 69) gültig abonniert wurde
                        $hasB09Order = Subscription::where('address_id', $address->id)
                            ->where('product_id', 69)
                            ->whereRaw('(start_year * 10 + start_quarter) <= ?', [$current])
                            ->where(function ($query) use ($current) {
                                $query
                                    ->whereRaw('(stop_year = 0 AND stop_quarter = 0)')
                                    ->orWhereRaw('(stop_year * 10 + stop_quarter) >= ?', [$current]);
                            })
                            ->exists();

                        if (!$hasB09Order && !$data['force_without_order']) {
                            Notification::make()
                                ->title('Nicht bestellt')
                                ->body("B09 wurde für {$year}/Q{$quarter} nicht bestellt. Bitte Haken setzen, um trotzdem einzufügen.")
                                ->warning()
                                ->send();
                            return;
                        }

                        // product_id=69 ist der B09 Ringversuch
                        // es sollen alle Methoden mit protocol=1 eingefügt werden
                        // die es für diese Probe gibt

                        $methods = Method::where('protocol', 1)
                            ->whereHas('substance', function ($query) {
                                $query->where('product_id', 69);
                            })
                            ->get();

                        $count = 0;

                        foreach ($methods as $method) {

                            // die korrekte Einheit für diese Methode ermitteln
                            $unitId = \App\Models\Unit::where('substance_id', $method->substance_id)
                                ->orderBy('sort') // sort = 1 → niedrigste zuerst
                                ->value('id');

                            $address->results()->create([
                                'method_id' => $method->id,
                                'survey_id'   => $surveyId,
                                'unit_id' => $unitId,
                                'method_num' => null,
                                'value' => null,
                                'additional_value' => null,
                                'created_at' => now(),
                                'staff_id' => 0,
                            ]);
                            $count++;

                            }


                         Notification::make()
                            ->title('Erfolgreich')
                            ->body("{$count} Resultate wurden erstellt.")
                            ->success()
                            ->send();
                    })
                    ->requiresConfirmation()
                    ->color('success')
                    ->icon('heroicon-o-plus-circle'),



            // B09 einfügen Action fertig



            // H3 einfügen Action


                  Action::make('add h03')
                    ->icon('heroicon-o-plus-circle')
                    ->label('H03 Einfügen')
                    ->form([


                        Forms\Components\Checkbox::make('force')
                            ->label('Einfügen auch wenn bereits H03 Einträge vorhanden sind.')
                            ->default(false),

                            Forms\Components\Checkbox::make('force_without_order')
                            ->label('Einfügen, auch wenn H03 nicht bestellt wurde.')
                            ->default(false),

                        Forms\Components\Select::make('staff_id')
                            ->label('Mitarbeiter')
                            ->searchable()
                            ->nullable()
                            ->default(0)
                            ->options(function ($livewire) {
                                $addressId = $livewire->ownerRecord->id;

                                return Staff::where('address_id', $addressId)
                                    ->orderBy('surname')
                                    ->get()
                                    ->mapWithKeys(fn ($staff) => [
                                        $staff->id => "{$staff->id} - {$staff->surname} {$staff->name}",
                                    ]);
                            })


                    ])
                    ->action(function (array $data, $livewire) {

                        $address = $livewire->ownerRecord;
                        $addressId = $livewire->ownerRecord->id;
                        $surveyId = $livewire->tableFilters['survey_id']['value'] ?? null;

                        if (!$surveyId) {
                            Notification::make()
                                ->title('Fehlender Filter')
                                ->body('Bitte wähle zuerst einen gültigen Ringversuch.')
                                ->danger()
                                ->send();
                            return;
                        }


                        // Jahr und Quartal des Surveys ermitteln für die Prüfung der Bestellung
                        $survey = Survey::find($surveyId);
                        if (!$survey) {
                            Notification::make()
                                ->title('Fehler')
                                ->body('Survey konnte nicht gefunden werden.')
                                ->danger()
                                ->send();
                            return;
                        }

                        // Die Mitarbeiternummer
                        $staffId = $data['staff_id'];

                         $methodIds = Method::whereHas('substance', fn($q) => $q->where('product_id', 20))
                             ->pluck('id');


                        $existingCount = $address->results()
                            ->whereIn('method_id', $methodIds)
                            ->where('survey_id', $surveyId)
                            ->where('staff_id', $staffId)
                            ->count();

                        if ($existingCount > 0 && empty($data['force'])) {
                            Notification::make()
                                ->title('Achtung')
                                ->body("Es existieren bereits {$existingCount} H03-Ergebnisse für diesen Mitarbeiter. Haken setzen, um trotzdem einzufügen.")
                                ->warning()
                                ->send();
                            return;
                        }


                        $year = $survey->year;
                        $quarter = $survey->quarter;
                        $current = $year * 10 + $quarter;

                        // Prüfen, ob H03 (product_id 20) gültig abonniert wurde
                        $hasB09Order = Subscription::where('address_id', $address->id)
                            ->where('product_id', 69)
                            ->whereRaw('(start_year * 10 + start_quarter) <= ?', [$current])
                            ->where(function ($query) use ($current) {
                                $query
                                    ->whereRaw('(stop_year = 0 AND stop_quarter = 0)')
                                    ->orWhereRaw('(stop_year * 10 + stop_quarter) >= ?', [$current]);
                            })
                            ->exists();

                        if (!$hasB09Order && !$data['force_without_order']) {
                            Notification::make()
                                ->title('Nicht bestellt')
                                ->body("H03 wurde für {$year}/Q{$quarter} nicht bestellt. Bitte Haken setzen, um trotzdem einzufügen.")
                                ->warning()
                                ->send();
                            return;
                        }



                        $staffId = $data['staff_id'];
                        $methods = Method::whereIn('substance_id', [867, 866, 865])->get();
                        $count = 0;

                        foreach ($methods as $method) {

                            $unitId = \App\Models\Unit::where('substance_id', $method->substance_id)
                                ->orderBy('sort') // sort = 1 → niedrigste zuerst
                                ->value('id');    // nur ID reicht



                            foreach ([1, 2] as $sampleId) {
                                Result::create([
                                    'staff_id' => $staffId,
                                    'survey_id' => $surveyId,
                                    'address_id' => $addressId,
                                    'sample_id' => $sampleId,
                                    'method_id' => $method->id,
                                    'unit_id' => $unitId,
                                    'method_num' => null,
                                    'value' => null,
                                    'additional_value' => null,
                                    'created_at' => now(),
                                ]);
                                $count++;
                            }
                        }

                        Notification::make()
                            ->title('Erfolgreich')
                            ->body("{$count} Resultate wurden erstellt.")
                            ->success()
                            ->send();
                    })
                    ->modalHeading('H03 erstellen')
                    ->modalSubmitActionLabel('Erstellen')
                    ->color('success'),


            // H3 Action fertig






            // Aus Protokoll einfügen


            Tables\Actions\Action::make('createResultsFromProtocols')
                ->label('Protokoll einfügen')
                ->icon('heroicon-o-plus-circle')
                ->color('success')
                ->requiresConfirmation()
                ->modalHeading('Protokoll-Einträge übernehmen')
                ->modalSubmitActionLabel('Erstellen')
                ->modalCancelActionLabel('Abbrechen')
                ->modalDescription(function ($livewire) {
                    $latestSurvey = \App\Models\Survey::where('status', 1)
                        ->orderByDesc('id')
                        ->first();

                    if (!$latestSurvey) {
                        return 'Kein aktiver Survey gefunden.';
                    }

                    $surveyTime = $latestSurvey->year * 10 + $latestSurvey->quarter;
                    $addressId = $livewire->ownerRecord->id;

                    $protocols = \App\Models\Protocol::query()
                        ->where('address_id', $addressId)
                        ->whereRaw('(start_year * 10 + start_quarter) <= ?', [$surveyTime])
                        ->where(function ($query) use ($surveyTime) {
                            $query->where(function ($q) {
                                $q->where('stop_year', 0)
                                    ->where('stop_quarter', 0);
                            })
                            ->orWhereRaw('(stop_year * 10 + stop_quarter) > ?', [$surveyTime]);
                        })
                        ->get();

                    if ($protocols->isEmpty()) {
                        return 'Es wurden keine passenden Protokolleinträge gefunden.';
                    }

                    return $protocols->map(function ($p) {
                        return "- Methode: {$p->method_id}, Probe: {$p->sample_id}, Einheit: {$p->unit_id}";
                    })->implode("\n");
                })
                ->action(function ($livewire) {
                    $latestSurvey = \App\Models\Survey::where('status', 1)
                        ->orderByDesc('id')
                        ->first();

                    if (!$latestSurvey) {
                        \Filament\Notifications\Notification::make()
                            ->title('Kein aktiver Survey gefunden')
                            ->danger()
                            ->send();
                        return;
                    }

                    $surveyTime = $latestSurvey->year * 10 + $latestSurvey->quarter;
                    $addressId = $livewire->ownerRecord->id;

                    $protocols = \App\Models\Protocol::query()
                        ->where('address_id', $addressId)
                        ->whereRaw('(start_year * 10 + start_quarter) <= ?', [$surveyTime])
                        ->where(function ($query) use ($surveyTime) {
                            $query->where(function ($q) {
                                $q->where('stop_year', 0)
                                    ->where('stop_quarter', 0);
                            })
                            ->orWhereRaw('(stop_year * 10 + stop_quarter) > ?', [$surveyTime]);
                        })
                        ->get();

                    $created = 0;

                    foreach ($protocols as $protocol) {
                        \App\Models\Result::create([
                            'survey_id'     => $latestSurvey->id,
                            'address_id'    => $protocol->address_id,
                            'method_id'     => $protocol->method_id,
                            'sample_id'     => $protocol->sample_id,
                            'unit_id'       => $protocol->unit_id,
                            'device_id'     => $protocol->device_id,
                            'device_num'    => $protocol->device_num,
                            'serialnumber'  => $protocol->serialnumber,
                            'department'    => $protocol->department,
                            'room_num'      => $protocol->room_num,
                        ]);
                        $created++;
                    }

                    \Filament\Notifications\Notification::make()
                        ->title("{$created} Ergebnisse erstellt")
                        ->success()
                        ->send();
                }),


    // Resinprot Action ------------------------------------

Action::make('resinprot')
    ->label('Protokolle aktualisieren (resinprot)')
    ->icon('heroicon-m-plus')
    ->modalHeading('Protokolle aktualisieren (resinprot)')
    ->modalDescription('Fehlende Protokolleinträge werden automatisch eingefügt – bestehende bleiben unverändert.')
    ->modalSubmitActionLabel('Erstellen')
    ->modalCancelActionLabel('Abbrechen')
    ->requiresConfirmation()
    ->action(function ($livewire) {
        $addressId = $livewire->ownerRecord->id;
        $surveyId = $livewire->tableFilters['survey_id']['value'] ?? null;

        if (! $surveyId) {
            Notification::make()
                ->title('Kein Ringversuch ausgewählt')
                ->danger()
                ->send();
            return;
        }

        // 🛑 Duplikate prüfen
        $duplicates = DB::table('protocols')
            ->select('method_id', 'device_num', 'sample_id', DB::raw('COUNT(*) as count'))
            ->where('address_id', $addressId)
            ->groupBy('method_id', 'device_num', 'sample_id')
            ->having('count', '>', 1)
            ->get();

if ($duplicates->isNotEmpty()) {


$duplicateList = $duplicates->map(function ($dup) {
    $device = $dup->device_num ?? '–';
    return "• Methode {$dup->method_id}, Gerät „{$device}“, Probe {$dup->sample_id} (x{$dup->count})";
})->implode('<br>');


    Notification::make()
        ->title('⚠️ Doppelte Protokolleinträge')
        ->body("Folgende Protokollkombinationen existieren mehrfach:<br><br>{$duplicateList}<br><br><b>Bitte manuell korrigieren.</b>")
        ->danger()
        ->send();

    return;
}


        $survey = DB::table('surveys')
            ->where('id', $surveyId)
            ->select('year', 'quarter')
            ->first();

        if (! $survey) {
            Notification::make()
                ->title('Ringversuch nicht gefunden')
                ->danger()
                ->send();
            return;
        }

        $results = DB::table('results')
            ->where('address_id', $addressId)
            ->where('survey_id', $surveyId)
            ->get();

        $protocols = DB::table('protocols')
            ->where('address_id', $addressId)
            ->get();

        $insertCount = 0;

        foreach ($results as $res) {
            $alreadyExists = $protocols->contains(function ($proto) use ($res, $survey) {
                $protoDevice = trim((string) ($proto->device_num ?? ''));
                $resultDevice = trim((string) ($res->device_num ?? ''));

                // Vergleich mit method_id, device_num, sample_id
                if (
                    $proto->method_id != $res->method_id ||
                    $protoDevice !== $resultDevice ||
                    ((int) $proto->sample_id ?? 0) !== ((int) $res->sample_id ?? 0)
                ) {
                    return false;
                }

                $start = ($proto->start_year * 10) + ($proto->start_quarter ?: 1);
                $stop = ($proto->stop_year > 0 ? $proto->stop_year : 9999) * 10
                      + ($proto->stop_quarter > 0 ? $proto->stop_quarter : 4);

                $current = ($survey->year * 10) + $survey->quarter;

                return $current >= $start && $current <= $stop;
            });

            if (! $alreadyExists) {
                DB::table('protocols')->insert([
                    'address_id'     => $addressId,
                    'method_id'      => $res->method_id,
                    'device_num'     => $res->device_num,
                    'sample_id'      => $res->sample_id,
                    'unit_id'        => $res->unit_id,
                    'device_id'      => $res->device_id == 0 ? null : $res->device_id,
                    'Serialnumber'   => $res->serialnumber,
                    'department'     => $res->department,
                    'room_num'       => $res->room_num,
                    'start_year'     => $survey->year,
                    'start_quarter'  => $survey->quarter,
                    'stop_year'      => 0,
                    'stop_quarter'   => 0,
                    'created_at'     => now(),
                    'updated_at'     => now(),
                ]);

                $insertCount++;
            }
        }

        Notification::make()
            ->title('Protokolle ergänzt')
            ->body("{$insertCount} neue Protokolleinträge wurden erstellt.")
            ->success()
            ->send();
    })

    // resinprot - Action fertig

])
            ->actions([
                Tables\Actions\EditAction::make()->slideOver()
                ->modalHeading('Resultat bearbeiten'),
                //Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }




}
