<?php

namespace App\Filament\Resources\StudentResource\RelationManagers;

use Filament\Forms;
use Filament\Tables;
use App\Models\Method;
use Filament\Forms\Form;
use Filament\Tables\Table;
use App\Models\SchoolResult;
use App\Models\SchoolProtocol;
use Illuminate\Support\Facades\DB;
use Filament\Forms\Components\Grid;
use Filament\Tables\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Builder;
use Filament\Forms\Components\Placeholder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Filament\Resources\RelationManagers\RelationManager;

class SchoolResultRelationManager extends RelationManager
{
    protected static string $relationship = 'schoolResult';





    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('student_id')
                    ->required()
                    ->maxLength(255)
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


Forms\Components\TextInput::make('sample_id')
                    ->columnStart(1)
                    ->type('number')
                    ->numeric()
                    ->step(1),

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

            Forms\Components\TextInput::make('value')
                ->label('Wert')
                ->numeric()
                ->reactive()
                ->nullable(),
                    




            ]);


           
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('student_id')
            ->defaultSort(function (Builder $query): Builder {
                return $query
                    ->join('methods', 'school_results.method_id', '=', 'methods.id')
                    ->join('substances', 'methods.substance_id', '=', 'substances.id')
                    ->join('products', 'substances.product_id', '=', 'products.id') 
                    ->leftJoin('instruments', 'methods.instrument_id', '=', 'instruments.id') 
                    ->orderBy('products.code')
                    ->orderBy('school_results.sample_id') 
                    ->orderBy('school_results.device_num')
                    ->orderBy('substances.sort')
                    ->orderBy('substances.textde')
                    ->orderBy('methods.sort_protocol')           
                    ->orderBy('instruments.textde') 
                    ->select('school_results.*');
            })



            ->columns([
                
                Tables\Columns\TextColumn::make('id'),
                Tables\Columns\TextColumn::make('method.substance.product.code')
                    ->label('Probe')
                    ->sortable(),
                
                Tables\Columns\TextColumn::make('sample_id')
                    ->label('Sample ID'),
                Tables\Columns\TextColumn::make('method_id'),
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

                ])
                ->sortable()
                ->searchable(),
                




                Tables\Columns\TextColumn::make('unit.unitsymbol.textde')
                ->label('Einheit'),
                Tables\Columns\TextColumn::make('device_num')
                ->label('Gerätenummer')
                ->searchable(),
            Tables\Columns\TextColumn::make('device.textde')
                ->label('Zusatzmethode'), 
            ])
            ->filters([
                //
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
                                    ->orderBy('number')
                                    ->get()
                                    ->mapWithKeys(function ($method) {
                                        $label = "{$method->number}: {$method->substancede}, {$method->instrumentde}";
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


                        TextInput::make('student_id')
                            ->columnStart(1)
                            ->label('Schülernummer')
                            ->disabled(),


                        TextInput::make('device_num')
                            ->columnStart(1)
                            ->label('Gerätenummer')
                            ->maxLength(10),



                        TextInput::make('value')
                            ->label('Wert')
                            ->numeric()
                            ->nullable()
                            ->columnSpan(2),


                    ]),
                ])
                ->color('success')


                ->action(function (array $data, $livewire) {
                    $schoolSurvey = $livewire->ownerRecord->school_survey_id;
                    $student = $livewire->ownerRecord->id;
                    //dump($student, $schoolSurvey, $data);



                    DB::table('school_results')->insert([
                        'school_survey_id'       => $schoolSurvey,
                        'student_id'        => $student,
                        'method_id'        => $data['method_id'],
                        'unit_id'          => $data['unit_id'],
                        'device_id'        => $data['device_id'] == 0 ? null : $data['device_id'],
                        'device_num'       => $data['device_num'],

                        'sample_id'        => $data['sample_id'],
                        'value'            => $data['value'],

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


// H3 einfügen Action
        
            
                  Action::make('add h03')
                    ->icon('heroicon-o-plus-circle')
                    ->label('H03 Einfügen')
                    ->form([

                        Forms\Components\Checkbox::make('force')
                            ->label('Einfügen auch wenn bereits H03 Einträge vorhanden sind.')
                            ->default(false),

                    ])
                    ->action(function (array $data, $livewire) {

                        $student = $livewire->ownerRecord;
                        $methodIds = Method::whereHas('substance', fn($q) => $q->where('product_id', 20))
                             ->pluck('id');


                        $existingCount = $student->schoolResults()
                            ->whereIn('method_id', $methodIds)
                            ->count();

                        if ($existingCount > 0 && empty($data['force'])) {
                            Notification::make()
                                ->title('Achtung')
                                ->body("Es existieren bereits {$existingCount} H03-Ergebnisse. Haken setzen, um trotzdem einzufügen.")
                                ->warning()
                                ->send();
                            return;
                        }



                        $methods = Method::whereIn('substance_id', [867, 866, 865])->get();
                        $count = 0;

                        // Durch alle Schüler dieses Surveys iterieren
                        
                            foreach ($methods as $method) {
                                $unitId = \App\Models\Unit::where('substance_id', $method->substance_id)
                                    ->orderBy('sort')
                                    ->value('id');

                                foreach ([1, 2] as $sampleId) {
                                    SchoolResult::create([
                                        'school_survey_id' => $student->school_survey_id,
                                        'student_id' => $student->id,
                                        'sample_id' => $sampleId,
                                        'method_id' => $method->id,
                                        'unit_id' => $unitId,
                                        'value' => null,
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

            Action::make('protokolleUebernehmen')
                ->label('Protokolle übernehmen')
                ->icon('heroicon-o-document-duplicate')
                ->action(function (RelationManager $livewire) {
                    $student = $livewire->ownerRecord;

                    // Gehe über student -> schoolSurvey (du brauchst diese Relation)
                    $schoolSurvey = $student->schoolSurvey;

                    // Falls nötig: Fehler werfen, wenn kein Survey
                    if (!$schoolSurvey) {
                        Notification::make()
                            ->title('Fehler')
                            ->body('Kein Schulversuch zugeordnet.')
                            ->danger()
                            ->send();
                        return;
                    }

                    // Alle Protokolle für diesen Survey holen
                    $protocols = SchoolProtocol::where('school_survey_id', $schoolSurvey->id)->get();

                    $count = 0;

                    foreach ($protocols as $protocol) {
                        SchoolResult::firstOrCreate([
                            'school_survey_id' => $schoolSurvey->id,
                            'student_id' => $student->id,
                            'method_id' => $protocol->method_id,
                            'sample_id' => $protocol->sample_id,
                        ], [
                            'unit_id' => $protocol->unit_id,
                            'value' => null,
                            'created_at' => now(),
                        ]);

                        $count++;
                    }

                    Notification::make()
                        ->title('Erfolgreich')
                        ->body("{$count} Ergebnisse aus Protokollen erstellt.")
                        ->success()
                        ->send();
                }),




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
