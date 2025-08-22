<?php

namespace App\Filament\Resources\AddressResource\RelationManagers;

use Filament\Forms;
use App\Models\Unit;
use Filament\Tables;
use App\Models\Method;
use App\Models\Survey;
use App\Models\Profile;
use Filament\Forms\Get;
use App\Models\Protocol;
use Filament\Forms\Form;
use Filament\Tables\Table;
use Filament\Forms\Components\Grid;
use Filament\Tables\Actions\Action;
use Filament\Tables\Filters\Filter;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Tables\Actions\BulkAction;
use Illuminate\Database\Eloquent\Model;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;
use Filament\Forms\Components\Placeholder;
use Filament\Support\Facades\FilamentToast;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Filament\Resources\RelationManagers\RelationManager;


use Carbon\Carbon;
use Maatwebsite\Excel\Facades\Excel;

// Excel Concerns
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Events\AfterSheet;



class ProtocolsRelationManager extends RelationManager
{
    protected static string $relationship = 'Protocols';
    protected static ?string $title = 'Protokoll-Abo';

    // public static function modifyQueryUsing(Builder $query): Builder
    // {
    //     return $query
    //         ->leftJoin('methods', 'protocols.method_id', '=', 'methods.id')
    //         ->leftJoin('substances', 'methods.substance_id', '=', 'substances.id')
    //         ->leftJoin('products', 'substances.product_id', '=', 'products.id')
    //         ->select('protocols.*', 'products.code as product_code')
    //         ->orderBy('product_code')
    //         ->orderBy('protocols.device_num')
    //         ->orderBy('methods.substancede');
    // }


    public function form(Form $form): Form
    {
        return $form
            ->columns(4)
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
                            fn($text, $id) => [$id => "{$text} ({$id})"]
                        )
                    )
                    ->searchable()
                    ->nullable(),

                Forms\Components\Select::make('sample_id')
                    ->columnstart(1)
                    ->label('ProbeNr')
                    ->default(0)
                    ->options(collect(range(0, 9))->mapWithKeys(fn($i) => [$i => (string) $i])->all()),
                   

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
                Forms\Components\TextInput::make('Serialnumber')
                    ->label('Seriennummer')
                    ->maxLength(10),
                Forms\Components\TextInput::make('department')
                    ->label('Abteilung')
                    ->numeric(),
                Forms\Components\TextInput::make('room_num')
                    ->label('Zimmernr')
                    ->nullable() ,    


                Forms\Components\TextInput::make('start_quarter')
                    ->columnStart(1)
                    ->label('Beginn Quartal')
                    ->numeric()
                    ->default(1),

                //Forms\Components\DateTimePicker::make('start_date'),
                Forms\Components\TextInput::make('start_year')
                        
                    ->label('Beginn Jahr')
                    ->default(date('Y'))
                    ->numeric(),

                //Forms\Components\DateTimePicker::make('stop_date'),

                Forms\Components\TextInput::make('stop_quarter')
                    
                ->label('End Quartal')
                    ->columnStart(1)
                    ->numeric()
                    ->default(0),

                Forms\Components\TextInput::make('stop_year')
                    
                    ->label('End Jahr')
                    ->numeric()
                    ->default(0),

            ]);
    }

    public function table(Table $table): Table
    {
        
        
        // Aktuelles Jahr & Quartal aus surveys mit status = 1
        $survey = Survey::where('status', 1)
            ->orderByDesc('year')
            ->orderByDesc('quarter')
            ->first();

        $currentYear = $survey->year ?? now()->year;
        $currentQuarter = $survey->quarter ?? ceil(now()->month / 3);
        $filterLabel = "Protokolle für {$currentQuarter}-{$currentYear}";
        
        $statusSurveys = Survey::where('status', 1)
                ->orderByDesc('id')
                ->take(2)
                ->get();

        $latestSurvey   = $statusSurveys->first();      // Aktuellster (für Default)
        $secondLatest   = $statusSurveys->last();       // Zweitletzter

        $minSurveyId = $secondLatest?->id ?? $latestSurvey?->id; // Fallback falls nur einer da ist
        $defaultSurveyId = $latestSurvey?->id ?? null;
        


        
        
        
        return $table



            ->defaultSort(function (Builder $query): Builder {
                return $query
                    ->join('methods', 'protocols.method_id', '=', 'methods.id')
                    ->join('substances', 'methods.substance_id', '=', 'substances.id')
                    ->join('products', 'substances.product_id', '=', 'products.id') 
                    ->orderBy('products.code')
                    ->orderBy('protocols.sample_id')
                    ->orderBy('protocols.device_num')
                    ->orderBy('substances.sort')
                    ->orderBy('substances.textde')
                    ->select('protocols.*');
            })




            ->recordTitleAttribute('method_id')
            
            ->columns([

                Tables\Columns\TextColumn::make('method.substance.product.code')
                    ->label('Probe')
                    ->searchable()
                    ,

                Tables\Columns\TextColumn::make('sample_id')
                    ->label('ProbeNr')
                    ,


                Tables\Columns\TextColumn::make('method.substance.textde')
                    ->label('Substanz')
                    ->searchable()
                    ,

                Tables\Columns\TextColumn::make('method.instrument.textde')
                    ->label('Gerät')
                    ->sortable()
                    ->searchable(),    

                Tables\Columns\TextColumn::make('method.number')
                    ->label('Methode NUM')
                    ->searchable()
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

                Tables\Columns\TextColumn::make('Serialnumber')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('department')
                    ->numeric()
                    ->toggleable(isToggledHiddenByDefault: true),


                    Tables\Columns\TextColumn::make('start_quarter')
                    ->label('Start Quartal')
                    ,

                Tables\Columns\TextColumn::make('start_year')
                    ->label('Start Jahr')
                ,


                Tables\Columns\TextInputColumn::make('stop_quarter')
                    ->label('End Quartal'),


                Tables\Columns\TextInputColumn::make('stop_year')
                    ->label('End Jahr'),

                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([


                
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

                SelectFilter::make('rva')
                    ->label('Ringversuch')
                    ->options(function () {
                        return Survey::query()
                            ->where('status', 1)
                            ->where('regular', 1)
                            ->orderByDesc('year')
                            ->orderByDesc('quarter')
                            ->select('id', 'year', 'quarter', 'suffix')
                            ->get()
                            ->mapWithKeys(function ($s) {
                                $rva   = (int) ($s->year * 100 + $s->quarter);
                                $label = sprintf(
                                    '%d-%d%s%s',
                                    $s->year,
                                    $s->quarter,
                                    $s->suffix ? ' ' . trim($s->suffix) : '',
                                    $s->id ? ' (' . $s->id . ')' : ''
                                );

                                return [$rva => $label];
                            })
                            ->toArray();
                    })
                    ->query(function (Builder $query, array $data) {
                        if (blank($data['value'])) {
                            return; // kein Filter -> "Alle"
                        }

                        $rva = (int) $data['value'];

                        $query->where(function ($q) use ($rva) {
                            $q->whereRaw('? >= ((start_year * 100) + start_quarter)', [$rva])
                                ->where(function ($q2) use ($rva) {
                                    $q2->whereRaw('? <= ((stop_year * 100) + stop_quarter)', [$rva])
                                        ->orWhere('stop_year', 0);
                                });
                        });
                    })
                    ->placeholder('Alle'),



            ])
            

            // Ein ganzes Profil für ein bestimmtes Gerät einfügen
            ->headerActions([


                Tables\Actions\Action::make('exportProtocolExcel')
                    ->label('Excel: Protokoll')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('success')
                    // Modal nur zeigen, wenn kein rva im Table-Filter gesetzt ist
                    ->visible(fn() => true)

                    ->form([
                        Forms\Components\Select::make('rva')
                            ->label('Ringversuch')
                            ->required()
                            ->searchable()
                            ->preload()
                            ->options(function () {
                                return Survey::query()
                                    ->where('status', 1)
                                    ->where('regular', 1)
                                    ->orderByDesc('year')
                                    ->orderByDesc('quarter')
                                    ->orderByRaw('suffix IS NOT NULL') // NULL zuerst
                                    ->orderByDesc('suffix')
                                    ->get(['id', 'year', 'quarter', 'suffix'])
                                    ->mapWithKeys(function ($s) {
                                        $rva   = (int) ($s->year * 100 + $s->quarter);
                                        $label = sprintf(
                                            '%d-%d%s (%d)',
                                            $s->year,
                                            $s->quarter,
                                            $s->suffix ? ' ' . trim($s->suffix) : '',
                                            $s->id
                                        );
                                        return [$rva => $label];
                                    })
                                    ->toArray();
                            })
                            // Default: erst den aktuellen Tabellenfilter übernehmen, sonst den neuesten Survey
                            ->default(function () {
                                // $current = data_get($this->getTableFiltersForm()->getState(), 'rva');
                                // if (!blank($current)) {
                                //     return (int) $current;
                                // }
                                $latest = Survey::query()
                                    ->where('status', 1)
                                    ->where('regular', 1)
                                    ->orderByDesc('year')
                                    ->orderByDesc('quarter')
                                    ->orderByRaw('suffix IS NOT NULL')
                                    ->orderByDesc('suffix')
                                    ->first(['year', 'quarter']);
                                return $latest ? (int) ($latest->year * 100 + $latest->quarter) : null;
                            }),
                    ])


                    ->modalHeading('Excel-Export: Protokoll')
                    ->modalSubmitActionLabel('XLS erstellen')
                    ->action(function (array $data) {

                        $rva = (int) ($data['rva'] ?? 0);
                        if ($rva <= 0) {
                            $this->notify('warning', 'Bitte einen Ringversuch auswählen.');
                            return null;
                        }

                        $year    = intdiv($rva, 100);
                        $quarter = $rva % 100;

                        // Teilnehmer (Owner des RelationManagers)
                        $address = $this->getOwnerRecord();

                        // 3) Survey für Titel (status=1 & regular=1, passend zu year/quarter)
                        $survey = Survey::query()
                            ->where('status', 1)
                            ->where('regular', 1)
                            ->where('year', $year)
                            ->where('quarter', $quarter)
                            ->orderByDesc('suffix') // falls mehrere, den "höchsten" nehmen
                            ->first();

                        // Fallback falls nicht gefunden
                        $surveyLabel = sprintf('%d-%d', $year, $quarter);
                        if ($survey) {
                            $surveyLabel = sprintf(
                                '%d-%d%s (%d)',
                                $survey->year,
                                $survey->quarter,
                                $survey->suffix ? ' ' . trim($survey->suffix) : '',
                                $survey->id
                            );
                        }

                        $sheetTitle = sprintf(
                            'Protokoll für Teilnehmer %s %s für Ringversuch %s',
                            $address->id,
                            $address->name,
                            $surveyLabel
                        );
                        $filename = 'Protokoll_' . $address->id . '_' . $year . '-' . $quarter . '_' . Carbon::now('Europe/Zurich')->format('Y-m-d') . '.xlsx';

                        // 4) Daten ermitteln: rva zwischen start..stop (oder open end)
                        //    Wir starten auf der bestehenden Relation des RelationManagers:
                        $query = $this->getRelationship()->getQuery();

                        $query
                            ->whereRaw('? >= ((protocols.start_year * 100) + protocols.start_quarter)', [$rva])
                            ->where(function ($q) use ($rva) {
                                $q->whereRaw('? <= ((protocols.stop_year * 100) + protocols.stop_quarter)', [$rva])
                                    ->orWhere('protocols.stop_year', 0);
                            })
                            // Joins für alle benötigten Felder
                            ->join('methods', 'methods.id', '=', 'protocols.method_id')
                            ->leftJoin('substances', 'substances.id', '=', 'methods.substance_id')
                            ->leftJoin('products', 'products.id', '=', 'substances.product_id')
                            ->leftJoin('instruments', 'instruments.id', '=', 'methods.instrument_id')
                            ->leftJoin('devices', 'devices.id', '=', 'protocols.device_id')
                            ->leftJoin('units', 'units.id', '=', 'protocols.unit_id')
                            ->leftJoin('unit_symbols', 'unit_symbols.id', '=', 'units.unit_symbol_id')
                            ->select([
                                'products.code as product_code',          // Probe
                                'substances.textde as substance_name',    // Substanz
                                'instruments.textde as instrument_name',  // Gerät
                                'methods.number as method_number',        // Methodennummer
                                'devices.textde as device_text',          // Zusatzmethode
                                'protocols.device_num',                   // Gerätenummer
                                'unit_symbols.textde as unit_symbol',     // Einheit
                            ])
                            // optionale Sortierung: Probe → Substanz → Gerät
                            ->orderByRaw('COALESCE(products.code, "")')
                            ->orderByRaw('COALESCE(substances.textde, "")')
                            ->orderByRaw('COALESCE(instruments.textde, "")');

                        $rows = $query->get();

                        // 5) Export-Klasse inline
                        $export = new class($rows, $sheetTitle) implements
                            FromCollection,
                            WithHeadings,
                            WithMapping,
                            WithEvents,
                            WithCustomStartCell
                        {
                            public function __construct(
                                protected $rows,
                                protected string $sheetTitle,
                            ) {}

                            public function collection()
                            {
                                return $this->rows;
                            }

                            public function startCell(): string
                            {
                                return 'A3';
                            }

                            public function headings(): array
                            {
                                return [
                                    'Probe',
                                    'Substanz',
                                    'Gerät',
                                    'Methodennummer',
                                    'Zusatzmethode',
                                    'Gerätenummer',
                                    'Einheit',
                                ];
                            }

                            public function map($row): array
                            {
                                return [
                                    $row->product_code,
                                    $row->substance_name,
                                    $row->instrument_name,
                                    $row->method_number,
                                    $row->device_text,
                                    $row->device_num,
                                    $row->unit_symbol,
                                ];
                            }

                            public function registerEvents(): array
                            {
                                return [
                                    AfterSheet::class => function (AfterSheet $event) {
                                        $sheet   = $event->sheet->getDelegate();
                                        $lastCol = 'G'; // 7 Spalten: A..G

                                        // Titel & Datum
                                        $sheet->mergeCells("A1:{$lastCol}1");
                                        $sheet->mergeCells("A2:{$lastCol}2");
                                        $sheet->setCellValue('A1', $this->sheetTitle);
                                        $sheet->setCellValue('A2', Carbon::now('Europe/Zurich')->format('d.m.Y'));

                                        // Styles
                                        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
                                        $sheet->getStyle('A2')->getFont()->setItalic(true);
                                        $sheet->getRowDimension(1)->setRowHeight(22);
                                        $sheet->getRowDimension(2)->setRowHeight(18);

                                        // Headings fett + Freeze + AutoFilter
                                        $sheet->getStyle("A3:{$lastCol}3")->getFont()->setBold(true);
                                        $sheet->freezePane('A4');

                                        $lastRow = $sheet->getHighestRow();
                                        $sheet->setAutoFilter("A3:{$lastCol}{$lastRow}");

                                        // Optional: Spaltenbreiten etwas anpassen
                                        $sheet->getColumnDimension('A')->setWidth(16); // Probe
                                        $sheet->getColumnDimension('B')->setWidth(24); // Substanz
                                        $sheet->getColumnDimension('C')->setWidth(22); // Gerät
                                        $sheet->getColumnDimension('D')->setWidth(16); // Methodennummer
                                        $sheet->getColumnDimension('E')->setWidth(20); // Zusatzmethode
                                        $sheet->getColumnDimension('F')->setWidth(16); // Gerätenummer
                                        $sheet->getColumnDimension('G')->setWidth(12); // Einheit

                                        $sheet->setTitle('Protokoll');
                                    },
                                ];
                            }
                        };

                        return Excel::download($export, $filename);
                    }),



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



                        Select::make('survey_id')
                            ->label('Startzeitpunkt (Quartal+Jahr)')
                            ->options(
                                Survey::where('id', '>=', $minSurveyId)
                                    ->orderByDesc('year')
                                    ->orderByDesc('quarter')
                                    ->get()
                                    ->mapWithKeys(fn($survey) => [
                                        $survey->id =>  'Q' . $survey->quarter . ' - ' . $survey->year,
                                    ])
                            )
                            ->default($defaultSurveyId)
                            ->required(),
                    ])

                    ->action(function (array $data, $livewire) {
                        $address = $livewire->ownerRecord;
                        $profile = \App\Models\Profile::findOrFail($data['profile_id']);
                        $methods = $profile->methods;
                        $methods = $profile->methods()->withPivot(['unit_id', 'sample_id'])->get();

                        $survey = \App\Models\Survey::findOrFail($data['survey_id']);

                        $currentYear = $survey->year;
                        $currentQuarter = $survey->quarter;

                        $deviceId = $data['device_id'];
                        $deviceNum = $data['device_num'];

                        $createdCount = 0;

                        foreach ($methods as $method) {

        // Pivot-Werte auslesen
        $pivotUnitId  = $method->pivot?->unit_id;
        $pivotSample  = $method->pivot?->sample_id;

        // Fallbacks: falls im Pivot nichts hinterlegt ist
        $unitId = $pivotUnitId
            ?: \App\Models\Unit::where('substance_id', $method->substance_id)
                ->where('sort', 1)
                ->value('id');

        $sampleId = $pivotSample ?? 0;

                            \App\Models\Protocol::create([
                                'address_id' => $address->id,
                                'method_id' => $method->id,
                                          'sample_id'     => $sampleId,   // <-- aus Pivot
            'unit_id'       => $unitId,     // <-- aus Pivot (oder Fallback)
                                'start_year' => $currentYear,
                                'start_quarter' => $currentQuarter,
                                'stop_year' => 0,
                                'stop_quarter' => 0,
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


                    // Methoden über Methodnnummern hinzufügen
Action::make('methoden_hinzufuegen')
    ->label('Methoden manuell hinzufügen')
    ->icon('heroicon-o-plus')
    ->form([
        TextInput::make('method_nums')
            ->label('Methodennummern (max. 20, mit Kommas)')
            ->placeholder('z. B. 101,202,305')
            ->required(),

        Select::make('device_id')
            ->label('Zusatzmethode')
            ->options(\App\Models\Device::orderBy('textde')->pluck('textde', 'id'))
            ->searchable()
            ->nullable(),

        TextInput::make('device_num')
            ->label('Gerätenummer')
            ->nullable(),

        Select::make('survey_id')
            ->label('Startzeitpunkt (Quartal + Jahr)')
            ->options(
                Survey::orderByDesc('year')
                    ->orderByDesc('quarter')
                    ->get()
                    ->mapWithKeys(fn ($survey) => [
                        $survey->id => 'Q' . $survey->quarter . ' - ' . $survey->year,
                    ])
            )
                ->default(
        fn () => Survey::where('status', 1)->orderByDesc('id')->value('id')
    )
            ->required(),
    ])
    ->action(function (array $data, $livewire) {
        $address = $livewire->ownerRecord;

        // 1. method_num-Eingabe verarbeiten
        $methodNums = collect(explode(',', $data['method_nums']))
            ->map(fn ($num) => trim($num))
            ->filter()
            ->unique()
            ->take(20);

       $methods = Method::whereIn('number', $methodNums)->get();

        $survey = Survey::findOrFail($data['survey_id']);
        $deviceId = $data['device_id'] ?? null;
        $deviceNum = $data['device_num'] ?? null;

        $createdCount = 0;

        foreach ($methods as $method) {
            $unitId = Unit::where('substance_id', $method->substance_id)
                ->where('sort', 1)
                ->value('id');

            Protocol::create([
                'address_id' => $address->id,
                'method_id' => $method->id,
                'sample_id' => 0,
                'unit_id' => $unitId,
                'start_year' => $survey->year,
                'start_quarter' => $survey->quarter,
                'stop_year' => 0,
                'stop_quarter' => 0,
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

                        Select::make('device_id')
                            ->columnSpan(2)
                            ->label('Zusatzmethode')
                            ->options(
                                \App\Models\Device::query()
                                    ->orderBy('textde')
                                    ->get()
                                    ->mapWithKeys(fn($device) => [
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
                                    ->mapWithKeys(fn($unit) => [
                                        $unit->id => optional($unit->unitSymbol)?->textde . " ({$unit->id})",
                                    ]);
                            })
                            ->reactive()
                            ->nullable(),


                        Forms\Components\TextInput::make('device_num')
                            ->columnStart(1)
                            ->label('Gerätenummer')
                            ->maxLength(10),
                        Forms\Components\TextInput::make('Serialnumber')
                            ->label('Seriennummer')
                            ->maxLength(10),
                        Forms\Components\TextInput::make('department')
                            ->label('Abteilung')
                            ->numeric(),
                        Forms\Components\TextInput::make('room_num')
                            ->label('Zimmernr')
                            ->nullable(),


                        TextInput::make('start_quarter')
                            ->numeric()
                            ->default(function () {
                                $survey = \App\Models\Survey::where('status', 1)
                                    ->orderByDesc('year')
                                    ->orderByDesc('quarter')
                                    ->first();

                                return $survey?->quarter ?? ceil(now()->month / 3);
                            })
                            ->columnStart(1),

                        TextInput::make('start_year')
                            ->numeric()
                            ->default(function () {
                                $survey = \App\Models\Survey::where('status', 1)
                                    ->orderByDesc('year')
                                    ->orderByDesc('quarter')
                                    ->first();

                                return $survey?->year ?? now()->year;
                            })
                            ->label('Start Jahr'),
                    ]),


                ])


                ->action(function (array $data, $livewire) {
                    $address = $livewire->ownerRecord;
                    $unitId = $data['unit_id'] ?? null;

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

                    $survey = \App\Models\Survey::where('status', 1)
                        ->orderByDesc('year')
                        ->orderByDesc('quarter')
                        ->first();

                    $currentYear = $survey->year ?? now()->year;
                    $currentQuarter = $survey->quarter ?? ceil(now()->month / 3);



                    \App\Models\Protocol::create([
                        'address_id' => $address->id,
                        'method_id' => $data['method_id'],
                        'sample_id' => $data['sample_id'],
                        'unit_id' => $unitId,  
                        'device_id' => $data['device_id'],
                        'device_num' => $data['device_num'],
                        'room_num' => $data['room_num'],
                        'start_year' => $data['start_year'],
                        'start_quarter' => $data['start_quarter'],
                        'stop_year' => 0,
                        'stop_quarter' => 0,
                    ]);

                    \Filament\Notifications\Notification::make()
                        ->title('Protokoll hinzugefügt')
                        ->success()
                        ->send();
                })
                ->modalHeading('Manuelles Protokoll hinzufügen')
            //->modalSubmitActionLabel('Speichern')
            //->modalWidth('full')
            //->requiresConfirmation(),




        ])




                 
            ->actions([
                Tables\Actions\EditAction::make()
                ->modalHeading('Protokoll - Eintrag bearbeiten'),
                //Tables\Actions\DeleteAction::make(),
            ])

            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),

                BulkAction::make('Zusatzinfos')
                    ->label('Zusatzinfos einfügen')
                    ->icon('heroicon-o-plus-circle')
                    ->form([
                        Select::make('device_id')
                            ->label('Zusatzmethode')
                            ->options(\App\Models\Device::orderBy('textde')->pluck('textde', 'id'))
                            ->searchable()
                            ->nullable(),

                        TextInput::make('device_num')
                            ->label('Gerätenummer')
                            ->maxLength(10)
                            ->nullable(),

                        TextInput::make('serialnumber')
                            ->label('Seriennummer')
                            ->maxLength(10)
                            ->nullable(),

                        TextInput::make('department')
                            ->label('Abteilung')
                            ->nullable(),

                        TextInput::make('room_num')
                            ->label('Zimmernummer')
                            ->nullable(),
                    ])
                    ->action(function (Collection $records, array $data) {
                            $count = 0;

                            foreach ($records as $record) {
                                $record->update([
                                    'device_id'    => $data['device_id'],
                                    'device_num'   => $data['device_num'],
                                    'serialnumber' => $data['serialnumber'],
                                    'department'   => $data['department'],
                                    'room_num'     => $data['room_num'],
                                ]);

                                $count++;
                            }

                            Notification::make()
                                ->title("{$count} Datensätze aktualisiert")
                                ->success()
                                ->send();
                        })
                        ->requiresConfirmation()
                        ->deselectRecordsAfterCompletion(),

                BulkAction::make('stop_period')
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

                            foreach ($records as $protocol) {
                                $updateData = [
                                    'stop_year' => $survey->year,
                                    'stop_quarter' => $survey->quarter,
                                ];

                                if (!empty($data['reset_dates'])) {
                                    $updateData['stop_year'] = 0;
                                    $updateData['stop_quarter'] = 0;
                                }

                                $protocol->update($updateData);
                            }




                        Notification::make()
                            ->title("Stopzeitpunkt für {$records->count()} Einträge gesetzt")
                            ->success()
                            ->send();
                    })
                    ->deselectRecordsAfterCompletion()
                    ->requiresConfirmation()
                    ->modalHeading('Stopzeitpunkt setzen')
                    ->modalSubmitActionLabel('Speichern')
    
    



                ]),

            ]);
    }
}
