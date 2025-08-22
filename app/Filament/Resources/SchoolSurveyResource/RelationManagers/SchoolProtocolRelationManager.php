<?php

namespace App\Filament\Resources\SchoolSurveyResource\RelationManagers;

use Filament\Forms;
use Filament\Tables;
use App\Models\Survey;
use App\Models\Profile;
use Filament\Forms\Form;
use Filament\Tables\Table;
use App\Models\SchoolSurvey;
use Filament\Forms\Components\Grid;
use Filament\Tables\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Builder;
use Filament\Forms\Components\Placeholder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Filament\Resources\RelationManagers\RelationManager;

class SchoolProtocolRelationManager extends RelationManager
{
    protected static string $relationship = 'schoolProtocol';

    protected static ?string $title = 'Protokoll';

    public function form(Form $form): Form
    {
        return $form
            ->schema([



                              //Forms\Components\TextInput::make('address_id'),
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

                Forms\Components\TextInput::make('sample_id')
                    ->columnStart(1)
                    ->type('number')
                    ->numeric()
                    ->step(1),

                Select::make('unit_id')
                    ->label('Einheit')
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
                    ->nullable(),




                    
                
                Forms\Components\TextInput::make('device_num')
                    ->columnStart(1)
                    ->label('Gerätenummer')
                    ->maxLength(10)
                    ,





            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('school_survey_id')

            ->defaultSort(function (Builder $query): Builder {
                return $query
                    ->join('methods', 'school_protocols.method_id', '=', 'methods.id')
                    ->join('substances', 'methods.substance_id', '=', 'substances.id')
                    ->join('products', 'substances.product_id', '=', 'products.id') 
                    ->orderBy('products.code')
                    ->orderBy('school_protocols.device_num')
                    ->orderBy('substances.sort')
                    ->orderBy('substances.textde')
                    ->select('school_protocols.*');
            })



            ->columns([
                


                Tables\Columns\TextColumn::make('method.substance.product.code')
                    ->label('Probe')
                    ->searchable()
                    ,
                Tables\Columns\TextColumn::make('method.substance.textde')
                    ->label('Substanz')
                    ->sortable(),
                Tables\Columns\TextColumn::make('method.instrument.textde')
                    ->label('Gerät')
                    ->sortable()
                    ->searchable(),    
                Tables\Columns\TextColumn::make('method.number')
                    ->label('Methode NUM')
                    ->sortable(), 
                Tables\Columns\TextColumn::make('method_id')
                    ->label('Methode ID')
                    //->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),     
                Tables\Columns\TextColumn::make('device.textde')
                    ->label('Zusatzmethode'),

                Tables\Columns\TextColumn::make('device_num')
                    ->label('Gerätenummer')
                    ->toggleable(),     

                Tables\Columns\TextColumn::make('unit.unitSymbol.textde')
                    ->label('Einheit'),




                
            ])
            ->filters([
                //
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make(),




                                Action::make('Profil hinzufügen')
                    ->label('Profil hinzufügen')
                    ->icon('heroicon-o-plus-circle')
                    ->form([
                        Select::make('profile_id')
                            ->label('Profil auswählen')
                            ->options(Profile::orderBy('textde')->pluck('textde', 'id'))
                            ->searchable()
                            ->required(),


                        Select::make('device_id')
                            ->label('Zusatzmethode')
                            ->options(\App\Models\Device::orderBy('textde')->pluck('textde', 'id'))
                            ->searchable()
                            ->nullable(),

                        TextInput::make('device_num')
                            ->label('Gerätenummer')
                            ->nullable(),




                    ])

                    ->action(function (array $data, $livewire) {
                        $schoolSurvey = $livewire->ownerRecord;

                        $profile = \App\Models\Profile::findOrFail($data['profile_id']);
                        $methods = $profile->methods;


                        $deviceId = $data['device_id'];
                        $deviceNum = $data['device_num'];

                        $createdCount = 0;

                        foreach ($methods as $method) {
                            // Duplikate vermeiden
                            // $exists = \App\Models\Protocol::where('address_id', $address->id)
                            //     ->where('method_id', $method->id)
                            //     ->exists();

                            // if ($exists) {
                            //     continue;
                            // }

                            // Unit mit sort = 1 für die substance_id suchen
                            $unitId = \App\Models\Unit::where('substance_id', $method->substance_id)
                                ->where('sort', 1)
                                ->value('id');

                            \App\Models\SchoolProtocol::create([
                                'school_survey_id' => $schoolSurvey->id,
                                'method_id' => $method->id,
                                'sample_id' => 0,
                                'unit_id' => $unitId,
                                'device_id' => $deviceId,
                                'device_num' => $deviceNum,
                            ]);

                            $createdCount++;
                        }

                        Notification::make()
                            ->title("{$createdCount} Methoden hinzugefügt")
                            ->success()
                            ->send();
                    })



                    ->requiresConfirmation()
                    ->modalHeading('Methodenprofil einfügen')
                    ->modalSubmitActionLabel('Einfügen'),


 // Die zweite Headeraction mit der eine einzelne Zeile eingefügt wird                
            Action::make('Neue Zeile')
                    ->label('Neue Zeile')
                    ->icon('heroicon-o-plus')
                    
                    ->form([
                    Grid::make(4)->schema([    

Select::make('method_id')
    ->label('Methode')
    ->columnSpan(2)
    ->options(
        \App\Models\Method::query()
            ->with(['substance.product', 'instrument'])
            ->get()
            ->sortBy([
                fn ($a, $b) => strcmp($a->substance?->product?->code ?? '', $b->substance?->product?->code ?? ''),
                fn ($a, $b) => strcmp($a->substance?->textde ?? '', $b->substance?->textde ?? ''),
                fn ($a, $b) => strcmp($a->instrument?->textde ?? '', $b->instrument?->textde ?? ''),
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
    ->afterStateUpdated(fn (callable $set) => $set('unit_id', null)),

                        Select::make('device_id')
                            ->columnSpan(2)
                            ->label('Zusatzmethode')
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
                            ->type('number')
                            ->numeric()
                            ->default(0)
                            ->step(1),


                        Select::make('unit_id')
                            ->label('Einheit')
                            
                            ->options(function (callable $get) {
                                $methodId = $get('method_id');

                                if (!$methodId) {
                                    return [];
                                }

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

                
                    Forms\Components\TextInput::make('device_num')
                        ->columnStart(1)
                        ->label('Gerätenummer')
                        ->maxLength(10)
                        ,




]),


            ])

            
            ->action(function (array $data, $livewire) {
                $schoolSurvey = $livewire->ownerRecord;





                \App\Models\SchoolProtocol::create([
                    'school_survey_id' => $schoolSurvey->id,

                    'method_id' => $data['method_id'],
                    'sample_id' => $data['sample_id'],
                    'unit_id' => $data['unit_id'],
                    'device_id' => $data['device_id'],
                    'device_num' => $data['device_num'],

                ]);

                \Filament\Notifications\Notification::make()
                    ->title('Schul-Protokoll hinzugefügt')
                    ->success()
                    ->send();
            })
            ->modalHeading('Manuelles Protokoll hinzufügen')
            //->modalSubmitActionLabel('Speichern')
            //->modalWidth('full')
            //->requiresConfirmation(),
                        
                
                
                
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
