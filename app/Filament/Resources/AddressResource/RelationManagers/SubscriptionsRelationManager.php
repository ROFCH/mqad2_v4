<?php

namespace App\Filament\Resources\AddressResource\RelationManagers;

use Filament\Forms;
use Filament\Tables;
use App\Models\Survey;
use App\Models\Product;
use Filament\Forms\Form;
use Filament\Tables\Table;
use App\Models\Subscription;
use Filament\Tables\Actions\Action;
use Filament\Tables\Filters\Filter;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\Checkbox;

use Filament\Forms\Components\Fieldset;
use Illuminate\Database\Eloquent\Model;
use Filament\Notifications\Notification;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;
use Filament\Tables\Columns\TextInputColumn;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Filament\Resources\RelationManagers\RelationManager;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Illuminate\Support\HtmlString;
use Filament\Support\Enums\MaxWidth;


class SubscriptionsRelationManager extends RelationManager
{
    protected static string $relationship = 'Subscriptions';
    protected static ?string $title = 'Bestellungen';

    public function form(Form $form): Form
    {
        $currentSurvey = Survey::where('status', 1)->orderByDesc('id')->first();
        
        return $form
            ->columns(4)
            ->schema([



                Forms\Components\Select::make('product_id')
                        ->optionsLimit(200)
                     ->columnSpan(2)
                     ->label('Probe')
                    ->required()
                    ->preload()
                    ->searchable()
                    ->relationship(
                        name:'product',
                        titleAttribute: 'code',
                        modifyQueryUsing: fn (Builder $query) => $query->where('sample',">",0)->orderBy('code'))
                    ->getOptionLabelFromRecordUsing(fn (Model $record) => "{$record->code} {$record->textde}"),


                Forms\Components\TextInput::make('sample_quantity')
                    ->label('Anzahl')
                    ->default(1),
                // Forms\Components\Select::make('product_id')
                //     ->optionsLimit(200)
                //     ->label('Probe')
                //     ->columnSpan(2)
                //     ->required()
                //     ->options(Product::where('sample', '>', 0)
                //         ->orderBy('code')
                //         ->get()
                //         ->pluck('code', 'id')) // oder für mehr Info:
                //         // ->mapWithKeys(fn ($product) => [$product->id => "{$product->code} {$product->textde}"])
                //     ->searchable(),


                    Forms\Components\TextInput::make('start_quarter')
                        ->columnStart(1)
                        ->default($currentSurvey?->quarter)
                        ->label('Start Quartal')
                        ->type('number')        // ← erzeugt das Pfeilfeld (Stepper)
                        ->numeric()             // ← für Validierung als Zahl
                        ->minValue(1)
                        ->maxValue(8)           // ← falls du z. B. 1–8 erlaubst
                        ->step(1),     
                // Forms\Components\TextInput::make('start_quarter')
                //         ->columnStart(1)
                //     ->label('Beginn Quartal')
                //     ->default($currentSurvey?->quarter),
                
                
                Forms\Components\TextInput::make('start_year')
                    
                    ->default($currentSurvey?->year)
                    ->label('Beginn Jahr')
                    ->type('number')   
                    ->numeric() 
                    ->step(1),


                Forms\Components\TextInput::make('stop_quarter')
                    ->columnStart(1)
                    ->label('End Quartal')
                    ->placeholder('Quartal')
                    ->numeric()
                    ->default(0)
                    ->type('number')   
                    ->numeric() 
                    ->step(1),  

                Forms\Components\TextInput::make('stop_year')
                    
                    ->label('End Jahr')
                    ->placeholder('Jahr')
                    ->default(0)
                    ->type('number')   
                    ->numeric() 
                    ->step(1),



                Forms\Components\Checkbox::make('free')
                    ->columnStart(1)
                    ->label('gratis'),


            ]);
    }

    public function table(Table $table): Table
    {
        
        
            // Aktuelles Jahr und Quartal aus Surveys holen
            $survey = \App\Models\Survey::where('status', 1)
                ->orderByDesc('year')
                ->orderByDesc('quarter')
                ->first();



            $currentYear = $survey->year ?? now()->year;
            $currentQuarter = $survey->quarter ?? ceil(now()->month / 3);
            $filterLabel = "Anmeldungen für {$currentQuarter}-{$currentYear}";
        
        
        
        
        return $table
            ->recordTitleAttribute('product_id')
            ->defaultSort('product.code', 'asc')
            ->columns([


                Tables\Columns\TextColumn::make('product.code')
                    ->label('Id')
                    ->sortable(),
                Tables\Columns\TextColumn::make('product.textde')
                    ->label('Probe'),
                Tables\Columns\TextColumn::make('sample_quantity')
                    ->label('Anzahl'),

                Tables\Columns\TextColumn::make('start_quarter')
                    ->label('Start Quartal'),    

                Tables\Columns\TextColumn::make('start_year')
                    ->label('Start Jahr'),

                Tables\Columns\TextInputColumn::make('stop_quarter')
                    ->label('End Quartal')
                    ->placeholder('Quartal'),

                Tables\Columns\TextInputColumn::make('stop_year')
                    ->label('End Jahr')
                    ->placeholder('Jahr'),

                Tables\Columns\CheckboxColumn::make('free')
                    ->label('gratis'),

            ])


            ->filters([


                // SelectFilter::make('subscription_status')
                //     ->label('Bestellungen')
                //     ->options([
                //         //'none' => 'Alle Bestellungen',
                //         'active' => 'Aktive und zukünftige Bestellungen',
                //         'current' => $filterLabel,
                //     ])
                //     ->default('current') // 👈 Standard ist jetzt Filter 3
                //     ->query(function (Builder $query, array $data) use ($currentYear, $currentQuarter) {
                //         return match ($data['value']) {
                //             'active' => $query->where(function ($query) use ($currentYear, $currentQuarter) {
                //                 $query->where(function ($q) {
                //                     $q->where('stop_year', 0)
                //                     ->where('stop_quarter', 0);
                //                 })->orWhere(function ($q) use ($currentYear, $currentQuarter) {
                //                     $q->where('stop_year', '>', $currentYear)
                //                     ->orWhere(function ($q) use ($currentYear, $currentQuarter) {
                //                         $q->where('stop_year', $currentYear)
                //                             ->where('stop_quarter', '>=', $currentQuarter);
                //                     });
                //                 });
                //             }),
                //             'current' => $query->where(function ($query) use ($currentYear, $currentQuarter) {
                //                 // Noch gültig
                //                 $query->where(function ($q) {
                //                     $q->where('stop_year', 0)
                //                     ->where('stop_quarter', 0);
                //                 })->orWhere(function ($q) use ($currentYear, $currentQuarter) {
                //                     $q->where('stop_year', '>', $currentYear)
                //                     ->orWhere(function ($q) use ($currentYear, $currentQuarter) {
                //                         $q->where('stop_year', $currentYear)
                //                             ->where('stop_quarter', '>=', $currentQuarter);
                //                     });
                //                 });
                //             })
                //             ->where(function ($query) use ($currentYear, $currentQuarter) {
                //                 // Bereits gestartet
                //                 $query->where('start_year', '<', $currentYear)
                //                     ->orWhere(function ($q) use ($currentYear, $currentQuarter) {
                //                         $q->where('start_year', $currentYear)
                //                             ->where('start_quarter', '<=', $currentQuarter);
                //                     });
                //             }),
                //             default => $query, // kein Filter
                //         };
                //     }),



                // Neuer Filter, nur Einträge für das aktuelle Jahr und die Zukunft anzeigen
                
                Filter::make('aktuelles_jahr')
                    ->label('Aktuelles Jahr')
                    ->default(true)
                    ->query(function (Builder $query) {
                        $currentYear = now()->year;
                        return $query->where(function ($query) use ($currentYear) {
                            $query->where('stop_year', 0)
                                  ->orWhere('stop_year', '>=', $currentYear);
                        });
                    }),

                // Filter aktuelles Jahr und Zukunft



])


            ->headerActions([


Action::make('exportExcel')
    ->label('Bestellungen als Excel exportieren')
    ->icon('heroicon-o-document-arrow-down')
    ->form([
        Forms\Components\Select::make('survey_id')
            ->label('Ringversuch wählen')
            ->options(
                Survey::where('status', 1)
                    ->orderBy('id', 'desc')
                    ->get()
                    ->mapWithKeys(fn ($survey) => [
                        $survey->id => 'RV ' . $survey->year . '/' . $survey->quarter,
                    ])
            )
            ->default(
                Survey::where('status', 1)
                    ->orderBy('id', 'desc')
                    ->value('id')
            )
            ->required(),
    ])
    ->action(function (array $data) {
        $survey = Survey::findOrFail($data['survey_id']);
        $rva = $survey->year * 100 + $survey->quarter;

        // Die ID des aktuellen Address-Datensatzes im RelationManager
        $addressId = $this->getOwnerRecord()->id;

        $results = DB::select(
            <<<SQL
            SELECT 
                p.code AS Programm,
                p.textde AS Bezeichnung,
                s.sample_quantity AS Anzahl,
                s.stop_quarter AS EndQuartal,
                s.stop_year AS EndJahr,
                s.free as Gratis
            FROM subscriptions s
            JOIN products p ON s.product_id = p.id
            WHERE (? >= ((s.start_year * 100) + s.start_quarter))
              AND (? <= ((s.stop_year * 100) + s.stop_quarter) OR s.stop_year = 0)
              AND s.address_id = ?
            
            ORDER BY p.code
            SQL,
            [$rva, $rva, $addressId]
        );

        $collection = collect($results)->map(fn ($row) => (array) $row);

        $filename = 'bestell_' . $rva . '_' . now()->format('mdHi') . '.xlsx';

        return Excel::download(
            new class($collection) implements 
                \Maatwebsite\Excel\Concerns\FromCollection,
                \Maatwebsite\Excel\Concerns\WithHeadings,
                \Maatwebsite\Excel\Concerns\ShouldAutoSize {
                
                public function __construct(public Collection $rows) {}

                public function collection(): Collection
                {
                    return $this->rows;
                }

                public function headings(): array
                {
                    return ['Programm', 'Bezeichnung', 'Anzahl', 'EndQuartal', 'EndJahr', 'Gratis'];
                }
            },
            $filename,
            ExcelFormat::XLSX
        );
    })
    ->color('success'),

Action::make('proben_hinzufuegen')
    ->label('Mehrere Proben hinzufügen')
    ->icon('heroicon-o-plus')
    ->modalWidth(MaxWidth::SevenExtraLarge)
    ->form([
        Forms\Components\Fieldset::make('Probenauswahl')
            ->columns(1)
            ->schema([
                Forms\Components\Grid::make([
                    'default' => 2,
                    'md'      => 3,
                    '2xl'     => 6,   // Spalten: B | G | H | I | K | U
                ])->schema([
                    Forms\Components\CheckboxList::make('proben_B')
                        ->hiddenLabel()   // Titel ausblenden
                        ->options(['B01' => 'B01','B02' => 'B02']),

                    Forms\Components\CheckboxList::make('proben_G')
                        ->hiddenLabel()
                        ->options(['G02' => 'G02', 'G06' => 'G06', 'G11' => 'G11', 'G14' => 'G14']),

                    Forms\Components\CheckboxList::make('proben_H')
                        ->hiddenLabel()
                        ->options(['H01' => 'H01', 'H02' => 'H02', 'H03' => 'H03','H10' => 'H10']),

                    Forms\Components\CheckboxList::make('proben_I')
                        ->hiddenLabel()
                        ->options(['I01' => 'I01','I07' => 'I07', 'I09' => 'I09']),

                    Forms\Components\CheckboxList::make('proben_K')
                        ->hiddenLabel()
                        ->options([
                            'K01' => 'K01', 'K03A' => 'K03A', 'K03B' => 'K03B',
                            'K08' => 'K08', 'K30' => 'K30', 'K31' => 'K31','K34' => 'K34', 'K41' => 'K41',
                        ]),

                    Forms\Components\CheckboxList::make('proben_U')
                        ->hiddenLabel()
                        ->options(['U02' => 'U02','U03' => 'U03','U04' => 'U04', 'U05' => 'U05', 'S01' => 'S01']),
                ]),
            ])
            ->columnSpanFull(),

        Forms\Components\Select::make('survey_id')
            ->label('Startzeitpunkt (Quartal + Jahr)')
            ->options(
                Survey::orderByDesc('year')
                    ->orderByDesc('quarter')
                    ->get()
                    ->mapWithKeys(fn ($s) => [$s->id => 'Q'.$s->quarter.' - '.$s->year])
            )
            ->default(fn () => Survey::where('status', 1)->orderByDesc('id')->value('id'))
            ->required(),
    ])
    ->modalHeading('Proben auswählen')
    ->modalSubmitActionLabel('Hinzufügen')
    ->action(function (array $data, $livewire) {
        $address = $livewire->ownerRecord;
        $survey  = Survey::findOrFail($data['survey_id']);

        // Aus den 6 Listen ein gemeinsames Array bilden:
        $auswahl = array_merge(
            $data['proben_B'] ?? [],
            $data['proben_G'] ?? [],
            $data['proben_H'] ?? [],
            $data['proben_I'] ?? [],
            $data['proben_K'] ?? [],
            $data['proben_U'] ?? [],
        );

        $mapping = [
            'B01' => ['product_id' => 30],
            'B02' => ['product_id' => 31],
            'G02' => ['product_id' => 7],
            'G06' => ['product_id' => 33],
            'G11' => ['product_id' => 73],
            'G14' => ['product_id' => 97],
            'H01' => ['product_id' => 10],
            'H02' => ['product_id' => 11],
            'H03' => ['product_id' => 20],
            'H10' => ['product_id' => 110],

            'I01' => ['product_id' => 16],
            'I07' => ['product_id' => 135],
            'I09' => ['product_id' => 152],
            'K01' => ['product_id' => 8],
            'K03A' => ['product_id' => 15],
            'K03B' => ['product_id' => 150],
            'K08' => ['product_id' => 12],
            'K30' => ['product_id' => 94],
            'K31' => ['product_id' => 96],
            'K34' => ['product_id' => 101],
            'K41' => ['product_id' => 134],
            'U02' => ['product_id' => 21],
            'U03' => ['product_id' => 22],
            'U04' => ['product_id' => 56],
            'U05' => ['product_id' => 72],
            'S01' => ['product_id' => 95],
        ];

        $createdCount = 0;

        foreach ($mapping as $code => $info) {
            if (! in_array($code, $auswahl, true)) {
                continue;
            }

            Subscription::create([
                'address_id'      => $address->id,
                'product_id'      => $info['product_id'],
                'sample_quantity' => 1,
                'start_year'      => $survey->year,
                'start_quarter'   => $survey->quarter,
                'stop_quarter'    => 0,
                'stop_year'       => 0,
            ]);

            $createdCount++;
        }

        \Filament\Notifications\Notification::make()
            ->title("{$createdCount} Proben hinzugefügt")
            ->success()
            ->send();
    }),



                Tables\Actions\CreateAction::make()
                ->label('Neues Probenabo')
                ->icon('heroicon-s-plus')
                ->modalHeading('Neues Probenabo erstellen'),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->label('Bearbeiten')
                    ->icon('heroicon-o-pencil-square')
                    
                ->modalHeading('Probenabo bearbeiten'),
                //Tables\Actions\DeleteAction::make(),
            ])



            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([

                    Tables\Actions\DeleteBulkAction::make(),


                    Tables\Actions\BulkAction::make('stop_period')
                        ->label('Stop-Zeitpunkt setzen')
                        ->icon('heroicon-o-calendar')
                        ->form(function () {
                            // Aktuelle und zweitletzte Surveys mit Status=1
                            $statusSurveys = Survey::where('status', 1)
                                ->orderByDesc('id')
                                ->take(2)
                                ->get();

                            $latestSurvey = $statusSurveys->first();
                            $secondLatest = $statusSurveys->last();

                            $minSurveyId = $secondLatest?->id ?? $latestSurvey?->id;
                            $defaultSurveyId = $latestSurvey?->id;

                            return [
                                Select::make('survey_id')
                                    ->label('Stopzeitpunkt (Jahr + Quartal)')
                                    ->options(
                                        Survey::where('id', '>=', $minSurveyId)
                                            ->where('regular', 1)
                                            ->orderByDesc('year')
                                            ->orderByDesc('quarter')
                                            ->get()
                                            ->mapWithKeys(fn($survey) => [
                                                $survey->id => $survey->year . ' - Q' . $survey->quarter,
                                            ])
                                    )
                                    ->default($defaultSurveyId)
                                    ->nullable(),
                                
                                Toggle::make('reset_dates')
                                    ->label('Stopzeitpunkt auf 0 setzen')
                                    ->helperText('Setzt Stop-Jahr und Quartal auf 0')
                                    ->default(false),

                                    
                            ];
                        })



                            ->action(function (array $data, $records) {
                                $survey = Survey::findOrFail($data['survey_id']);

                                foreach ($records as $subscription) {
                                    $updateData = [
                                        'stop_year' => $survey->year,
                                        'stop_quarter' => $survey->quarter,
                                    ];

                                    if (!empty($data['reset_dates'])) {
                                        $updateData['stop_year'] = 0;
                                        $updateData['stop_quarter'] = 0;
                                    }

                                    $subscription->update($updateData);
                                }




                            Notification::make()
                                ->title("Stopzeitpunkt für {$records->count()} Einträge gesetzt")
                                ->success()
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion()
                        ->requiresConfirmation()
                        ->modalHeading('Stopzeitpunkt setzen')
                        ->modalSubmitActionLabel('Speichern'),

 Tables\Actions\BulkAction::make('start_period')
                    ->label('Start-Zeitpunkt setzen')
                    ->icon('heroicon-o-calendar')
                    ->form(function () {
                        // Aktuelle und zweitletzte Surveys mit Status=1
                        $statusSurveys = Survey::where('status', 1)
                            ->orderByDesc('id')
                            ->take(2)
                            ->get();

                        $latestSurvey = $statusSurveys->first();
                        $secondLatest = $statusSurveys->last();

                        $minSurveyId = $secondLatest?->id ?? $latestSurvey?->id;
                        $defaultSurveyId = $latestSurvey?->id;

                        return [
                            Select::make('survey_id')
                                ->label('Startzeitpunkt (Jahr + Quartal)')
                                ->options(
                                    Survey::where('id', '>=', $minSurveyId)
                                        ->where('regular', 1)
                                        ->orderByDesc('year')
                                        ->orderByDesc('quarter')
                                        ->get()
                                        ->mapWithKeys(fn($survey) => [
                                            $survey->id => $survey->year . ' - Q' . $survey->quarter,
                                        ])
                                )
                                ->default($defaultSurveyId)
                                ->nullable(),
                            
                            
                                
                        ];
                    })



                        ->action(function (array $data, $records) {
                            $survey = Survey::findOrFail($data['survey_id']);

                            foreach ($records as $subscription) {
                                $updateData = [
                                    'start_year' => $survey->year,
                                    'start_quarter' => $survey->quarter,
                                ];



                                $subscription->update($updateData);
                            }




                        Notification::make()
                            ->title("Startzeitpunkt für {$records->count()} Einträge gesetzt")
                            ->success()
                            ->send();
                    })
                    ->deselectRecordsAfterCompletion()
                    ->modalHeading('Startzeitpunkt setzen')
                    ->modalSubmitActionLabel('Speichern')


                ]),


           





                ]);
                


            
    }
}
