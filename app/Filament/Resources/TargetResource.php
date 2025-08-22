<?php

namespace App\Filament\Resources;

use Filament\Forms;
use Filament\Tables;
use App\Models\Method;
use App\Models\Result;
use App\Models\Sample;

use App\Models\Survey;
use App\Models\Target;
use Filament\Forms\Get;

use Filament\Forms\Form;
use App\Models\Substance;
use Illuminate\Support\Str;
use Filament\Tables\Table;   
use Filament\Resources\Resource;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

use Filament\Tables\Contracts\HasTable;
use Illuminate\Database\Eloquent\Model;

use App\Filament\Exports\TargetExporter;
use Filament\Notifications\Notification;

use Maatwebsite\Excel\Events\AfterSheet;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithTitle;

use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithMapping;



use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Concerns\WithHeadings;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;


use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Filament\Tables\Actions\Action;            
use App\Filament\Resources\TargetResource\Pages;
use Filament\Tables\Actions\ExportAction;       
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

use Illuminate\Database\Eloquent\SoftDeletingScope;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use App\Filament\Resources\TargetResource\RelationManagers;









class TargetResource extends Resource
{
    protected static ?string $model = Target::class;

    protected static ?string $navigationIcon = 'heroicon-o-check-circle';
    protected static ?string $navigationLabel = 'Zielwerte';
    protected static ?string $navigationGroup = 'Zielwerte';

    protected static ?string $pluralModelLabel = 'Zielwerte';
    protected static ?string $modelLabel = 'Zielwert';

    public static function form(Form $form): Form
    {
        return $form
            ->columns(11)
            ->schema([
                // Forms\Components\Select::make('method_id')
                //     ->relationship('method', 'id'),
                Forms\Components\TextInput::make('method_id')
                    ->label('Methoden - ID')
                    ->numeric(),  

 

                Forms\Components\Select::make('sample_id')
                    ->label('ProbeNr')
            
                    ->default(0)
                    ->options(collect(range(0, 9))->mapWithKeys(fn($i) => [$i => (string) $i])->all())
                    ->default(null),
                    



                Forms\Components\TextInput::make('method_num')
                    ->label('Methodennummer')
                    ->numeric(),
                Forms\Components\TextInput::make('substancede')
                    ->label('Substanzinfo')
                    ->maxLength(50),
                Forms\Components\TextInput::make('instrumentde')
                    ->label('Substanzinfo')
                    ->maxLength(50),
                Forms\Components\TextInput::make('statustarget_id')
                    ->helperText('>=4 wird nicht mehr berechnet')
                    ->numeric(),    
                // Forms\Components\Select::make('statustarget')
                //     ->columnStart(1)
                //     ->columnSpan(2)
                //     ->label('Status')
                //     ->relationship('statustarget', 'textde'),
                Forms\Components\TextInput::make('value')
                    ->columnStart(1)
                    ->label('Prov Zielwert')
                    ->columnstart(1)
                    ->numeric(),
                Forms\Components\TextInput::make('mean')
                    ->label('Zielwert')
                    ->helperText('Zielwert, kann verändert werden')

                    ->numeric(),
                Forms\Components\TextInput::make('effective_toleranceabs')
                    ->label('Abweichung')
                    ->helperText('Absolute Abweichung, kann verändert werden')
                    ->numeric(),
 
                Forms\Components\TextInput::make('code')
                    ->helperText('Alle richtigen Codes, durch Kommas getrennt')
                    ->columnstart(1)
                    ->columnspan(3)
                    ->maxLength(50),    
                Forms\Components\TextInput::make('total')
                    ->label('Alle')
                    ->columnstart(1)
                    ->numeric(),
                Forms\Components\TextInput::make('count1')
                    ->label('sehr gut')
                    ->numeric(),
                Forms\Components\TextInput::make('count2')
                    ->label('gut')
                    ->numeric(),
                Forms\Components\TextInput::make('count3')
                    ->label('ungenügend')
                    ->numeric(),
                Forms\Components\TextInput::make('count4')
                    ->label('Ausreisser')
                    ->numeric(),

                Forms\Components\TextInput::make('sum')
                    ->numeric(),
                Forms\Components\TextInput::make('l1')
                    ->label('Anzahl Negativ')
                    ->columnstart(1)
                    ->numeric(),
                Forms\Components\TextInput::make('l2')
                    ->label('Anzahl Positiv')
                    ->numeric(),
                Forms\Components\TextInput::make('l3')
                    ->label('Anzahl Grenzwertig')
                    ->numeric(),
                Forms\Components\TextInput::make('lg')
                    ->label('Total Werte')
                    ->numeric(),
                Forms\Components\TextInput::make('lt1')
                    ->label('Total Negativ pro Substanz')
                    ->numeric(),
                Forms\Components\TextInput::make('lt2')
                    ->label('Total Positiv pro Substanz')
                    ->numeric(),
                Forms\Components\TextInput::make('lt3')
                    ->label('Total Grenz. pro Substanz')
                    ->numeric(),

                Forms\Components\TextInput::make('sq1')
                    ->columnstart(1)
                    ->numeric(),
                Forms\Components\TextInput::make('sq2')
                    ->numeric(),
                Forms\Components\TextInput::make('sq3')
                    ->numeric(),
                Forms\Components\TextInput::make('sq4')
                    ->numeric(),
                Forms\Components\TextInput::make('sq5')
                    ->numeric(),
                Forms\Components\TextInput::make('sq6')
                    ->numeric(),
                Forms\Components\TextInput::make('sq7')
                    ->numeric(),
                Forms\Components\TextInput::make('sq8')
                    ->numeric(),
                Forms\Components\TextInput::make('sq9')
                    ->numeric(),
                Forms\Components\TextInput::make('sq10')
                    ->numeric(),    
                Forms\Components\TextInput::make('sq11')
                    ->numeric(),    
                Forms\Components\TextInput::make('autp')
                    ->label('Typ der Auswertung 1=qnt, 2=qlt, 3=sqnt')
                    ->numeric(),
              

                Forms\Components\TextInput::make('fmit')
                    ->numeric(),


                Forms\Components\TextInput::make('points')
                    ->numeric(),

                
                // Forms\Components\TextInput::make('quarter')
                //     ->label('Quarter')
                //     ->columnstart(1)
                //     ->numeric(),
                // Forms\Components\TextInput::make('year')
                //     ->label('Jahr')
                //     ->numeric(),

                Forms\Components\TextInput::make('survey_id')
                    ->label('Ringversuchs ID')
                    ->numeric(),
                Forms\Components\TextInput::make('beme')
                    ->label('Bemerkungen')
                    ->columnstart(1)
                    ->columnspan(4)
                    ->maxLength(50),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->striped()
            ->paginated([10, 25, 50, 100])
            ->defaultSort('method_num', 'asc')
            ->columns([
                Tables\Columns\TextColumn::make('method_id')
                    ->label('Methodenindex')
                    ->sortable()
                    ->searchable(isIndividual: true)
                    ->toggleable(),
                Tables\Columns\TextColumn::make('method_num')
                    ->label('Methodennummer')
                    ->sortable()
                    //->searchable(isIndividual: true)
                    ->toggleable(isToggledHiddenByDefault: true),   
                Tables\Columns\TextColumn::make('method.substance.product.code')
                    ->label('Ringversuch')
                    ->searchable(),
                       
                Tables\Columns\TextColumn::make('sample_id')
                    
                    ->numeric()
                    ->toggleable(),

                 
                Tables\Columns\TextColumn::make('method.substance.textde')
                    ->label('Substanz')
                    ->searchable(),
                Tables\Columns\TextColumn::make('method.instrument.textde')
                    ->label('Gerät')
                    ->searchable(),
                // Tables\Columns\TextColumn::make('value')
                //     ->numeric()
                //     ->sortable(),
                Tables\Columns\TextInputColumn::make('mean')
                    ->label('Zielwert'),
                Tables\Columns\TextInputColumn::make('code'),    
                Tables\Columns\TextColumn::make('effective_toleranceabs')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('statustarget.textde'),       
                // Tables\Columns\TextColumn::make('total')
                //     ->numeric()
                //     ->sortable(),
                // Tables\Columns\TextColumn::make('count1')
                //     ->numeric()
                //     ->sortable(),
                // Tables\Columns\TextColumn::make('count2')
                //     ->numeric()
                //     ->sortable(),
                // Tables\Columns\TextColumn::make('count3')
                //     ->numeric()
                //     ->sortable(),
                // Tables\Columns\TextColumn::make('count4')
                //     ->numeric()
                //     ->sortable(),

                // Tables\Columns\TextColumn::make('sum')
                //     ->numeric()
                //     ->sortable(),
                // Tables\Columns\TextColumn::make('l1')
                //     ->numeric()
                //     ->sortable(),
                // Tables\Columns\TextColumn::make('l2')
                //     ->numeric()
                //     ->sortable(),
                // Tables\Columns\TextColumn::make('l3')
                //     ->numeric()
                //     ->sortable(),
                // Tables\Columns\TextColumn::make('lg')
                //     ->numeric()
                //     ->sortable(),
                // Tables\Columns\TextColumn::make('lt1')
                //     ->numeric()
                //     ->sortable(),
                // Tables\Columns\TextColumn::make('lt2')
                //     ->numeric()
                //     ->sortable(),
                // Tables\Columns\TextColumn::make('lt3')
                //     ->numeric()
                //     ->sortable(),
                // Tables\Columns\TextColumn::make('stat')
                //     ->numeric()
                //     ->sortable(),
                // Tables\Columns\TextColumn::make('sq1')
                //     ->numeric()
                //     ->sortable(),
                // Tables\Columns\TextColumn::make('sq2')
                //     ->numeric()
                //     ->sortable(),
                // Tables\Columns\TextColumn::make('sq3')
                //     ->numeric()
                //     ->sortable(),
                // Tables\Columns\TextColumn::make('sq4')
                //     ->numeric()
                //     ->sortable(),
                // Tables\Columns\TextColumn::make('sq5')
                //     ->numeric()
                //     ->sortable(),
                // Tables\Columns\TextColumn::make('sq6')
                //     ->numeric()
                //     ->sortable(),
                // Tables\Columns\TextColumn::make('sq7')
                //     ->numeric()
                //     ->sortable(),
                // Tables\Columns\TextColumn::make('sq8')
                //     ->numeric()
                //     ->sortable(),
                // Tables\Columns\TextColumn::make('sq9')
                //     ->numeric()
                //     ->sortable(),
                // Tables\Columns\TextColumn::make('sq10')
                //     ->numeric()
                //     ->sortable(),
                // Tables\Columns\TextColumn::make('sq11')
                //     ->numeric()
                //     ->sortable(),
                // Tables\Columns\TextColumn::make('autp')
                //     ->numeric()
                //     ->sortable(),
                // Tables\Columns\TextColumn::make('beme')
                //     ->searchable(),

                // Tables\Columns\TextColumn::make('fmit')
                //     ->numeric()
                //     ->sortable(),
                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                // Tables\Columns\TextColumn::make('points')
                //     ->numeric()
                //     ->sortable(),
                Tables\Columns\TextColumn::make('survey_id')
                    ->numeric()
                    ->sortable(),
            ])
            ->filters([

                SelectFilter::make('survey_id')
                            ->label('Ringversuch')
                            // Optionen dynamisch laden
                            ->options(function () {
                                return Survey::query()
                                    ->where('status', 1)
                                    //->where('regular', 1)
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
                                    //->where('regular', 1)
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
                Tables\Actions\EditAction::make(),
            ])

            ->headerActions([
                ExportAction::make()->exporter(TargetExporter::class),

                Action::make('exportExcel')
                    ->label('Resultate als Excel exportieren')
                    ->icon('heroicon-o-document-arrow-down')
                    ->color('success')
                    ->form([
Forms\Components\Select::make('substance_id')
    ->label('Substanz')
    ->options(function () {
        return \App\Models\Substance::query()
            ->leftJoin('products', 'products.id', '=', 'substances.product_id')
            // NULL-Codes nach unten (MySQL/MariaDB):
            ->orderByRaw('products.code IS NULL')   // 0 (nicht null) vor 1 (null)
            ->orderBy('products.code')
            ->orderBy('substances.textde')
            ->select([
                'substances.id',
                // Label in SQL bauen: "CODE – Substanz" (CODE wird automatisch weggelassen, wenn NULL)
                DB::raw("CONCAT_WS(' – ', products.code, substances.textde) as label"),
            ])
            ->pluck('label', 'substances.id')
            ->all();
    })
    ->searchable()
    ->preload()
    ->live(),

                        Forms\Components\Select::make('survey_id')
                            ->label('Survey')
                            ->options(function () {
                                return Survey::orderByDesc('year')
                                    ->orderByDesc('quarter')
                                    ->get()
                                    ->mapWithKeys(fn($s) => [$s->id => "{$s->quarter} {$s->year} {$s->suffix}"]);
                            })
                            ->searchable()
                            ->preload()
                            ->default(function (HasTable $livewire) {
                                // Versuch 1: typische v3-Struktur: ['survey_id' => ['value' => ...]]
                                $fromFilter = data_get($livewire, 'tableFilters.survey_id.value');

                                // Versuch 2: falls der Filter flach speichert: ['survey_id' => ...]
                                $fromFilter ??= data_get($livewire, 'tableFilters.survey_id');

                                // Fallback auf def_survey
                                return $fromFilter ?? Survey::where('def_survey', true)->value('id');
                            }),


                        Forms\Components\Select::make('sample_id')
                            ->label('Sample (0–10)')
                            ->options(fn() => collect(range(0, 10))->mapWithKeys(fn($n) => [$n => (string) $n]))
                            ->required()
                            ->default(0),
                    ])


->action(function (array $data) {
    // 0) Methoden zur Substanz
    $methodIds = Method::query()
        ->where('substance_id', $data['substance_id'])
        ->pluck('id');

    if ($methodIds->isEmpty()) {
        \Filament\Notifications\Notification::make()
            ->title('Keine Methoden gefunden')
            ->body('Für die gewählte Substanz existieren keine Methoden.')
            ->danger()
            ->send();
        return null;
    }

    // 1) Resultate-Query (Tab „Resultate”) – mit SI-Wert & SI-Einheit
  $queryResults = Result::query()
    ->join('methods', 'methods.id', '=', 'results.method_id')

    // Einheit der Resultate
    ->leftJoin('units', 'units.id', '=', 'results.unit_id')
    ->leftJoin('unit_symbols', 'unit_symbols.id', '=', 'units.unit_symbol_id')

    // SI-Einheit via substance_id + sort=1
    ->leftJoin('units as units_si', function ($join) {
        $join->on('units_si.substance_id', '=', 'methods.substance_id')
             ->where('units_si.sort', 1);
    })
    ->leftJoin('unit_symbols as unit_symbols_si', 'unit_symbols_si.id', '=', 'units_si.unit_symbol_id')

    // Adressen / Geräte
    ->leftJoin('addresses',  'addresses.id',  '=', 'results.address_id')
    ->leftJoin('instruments','instruments.id','=','methods.instrument_id')
    ->leftJoin('devices',    'devices.id',    '=', 'results.device_id')

    // Zielwerte (für denselben Survey & Methode)
    ->leftJoin('targets', function ($join) {
        $join->on('targets.method_id', '=', 'results.method_id')
             ->on('targets.survey_id', '=', 'results.survey_id');
    })

    ->whereIn('results.method_id', $methodIds)
    ->where('results.sample_id', $data['sample_id'])
    ->where('results.survey_id', $data['survey_id'])

    ->select([
        'results.address_id       as Adresse',
        'addresses.name           as Name',
        'results.sample_id        as Sample',
        'results.value            as Wert',
        'unit_symbols.textde      as Einheit',

        // SI-Wert & SI-Einheit
        DB::raw('results.value * COALESCE(units.conversion, 1) as SI_Wert'),
        'unit_symbols_si.textde   as SI_Einheit',

        // Zielwert (in SI) & r = (SI_Wert - mean) / effective_toleranceabs
        'targets.mean             as Zielwert',
        DB::raw('ROUND( (results.value * COALESCE(units.conversion, 1) - targets.mean) / NULLIF(targets.effective_toleranceabs, 0), 2) as r'),

        // Gerät / Zusatzinfos
        'instruments.textde       as Geraet',
        'results.device_num       as Geraetenummer',
        'devices.textde           as Zusatzmethode',

        'methods.id               as Methode',
    ])
    ->orderBy('addresses.name');

    // 2) Zielwerte-Query (Tab „Zielwerte”) inkl. statmethods (unverändert zu vorher)
    $targetsQuery = Target::query()
        ->join('methods', 'methods.id', '=', 'targets.method_id')
        ->join('substances', 'substances.id', '=', 'methods.substance_id')
        ->leftJoin('instruments', 'instruments.id', '=', 'methods.instrument_id')
        // Einheit über Substance + sort = 1
        ->leftJoin('units', function ($join) {
            $join->on('units.substance_id', '=', 'methods.substance_id')
                 ->where('units.sort', 1);
        })
        ->leftJoin('unit_symbols', 'unit_symbols.id', '=', 'units.unit_symbol_id')
        // Statistik: method_id + survey_id + sample_id
        ->leftJoin('statmethods', function ($join) use ($data) {
            $join->on('statmethods.method_id', '=', 'targets.method_id')
                 ->on('statmethods.survey_id', '=', 'targets.survey_id')
                 ->where('statmethods.sample_id', $data['sample_id']);
        })
        ->where('targets.survey_id', $data['survey_id'])
        ->where('methods.substance_id', $data['substance_id'])
        ->select([
            'methods.id                   as Methode_id',
            'methods.number               as Methodennummer',
            'instruments.textde           as Geraet',
            'targets.mean                 as Zielwert',
            'unit_symbols.textde          as Einheit',
            'targets.effective_toleranceabs as Toleranz',
            'statmethods.cnt_valid        as Anzahl',
            'statmethods.calc_durch       as Mittelwert',
            'statmethods.calc_median      as Median',
            'statmethods.calc_cv          as VK',
            'statmethods.calc_ux          as UX',
            'statmethods.cnt_ok           as ok',
            'statmethods.cnt_insufficient as ungenuegend',
            'statmethods.cnt_outlier      as Ausreisser',
            'statmethods.updated_at       as Datum_Berechnung',
        ])
        ->orderBy('methods.number')
        ->orderBy('methods.id');

    // 3) Dateiname & Titel
    $survey = Survey::find($data['survey_id']);
    $sub    = Substance::find($data['substance_id']);

    $labelSurvey = $survey ? "{$survey->year}Q{$survey->quarter}" : 'survey';
    $labelSample = (string) $data['sample_id'];
    $labelSub    = Str::of($sub?->textde ?? $sub?->name ?? 'substance')->slug('_');
    $filename    = "results_{$labelSurvey}_s{$labelSample}_{$labelSub}_" . now()->format('Ymd_His') . ".xlsx";

    // Zielwerte: 2 Titelzeilen
    $subLabel = $sub->textde ?? $sub->name ?? 'Substanz';
    $titleTargetsLine1 = "{$survey->year}-{$survey->quarter} ({$data['survey_id']}) - {$subLabel}";
    $tol = $sub->tolerance;
    if (!is_null($tol) && $tol > 0 && $tol <= 1) $tol *= 100;
    $tolStr = is_null($tol) ? '—' : rtrim(rtrim(number_format($tol, 4, ',', ''), '0'), ',') . '%';
    $titleTargetsLine2 = "Qualab Toleranz: {$tolStr}";

    // Resultate: 1 Titelzeile
    $titleResults = "Resultate – {$subLabel}, {$survey->year}-{$survey->quarter}, Sample {$labelSample}";

    // 4) Download: Workbook mit 2 Sheets
    return Excel::download(
        new class($targetsQuery, $queryResults, $titleTargetsLine1, $titleTargetsLine2, $titleResults) implements WithMultipleSheets {

            public function __construct(
                public Builder $targets,
                public Builder $results,
                public string $tTargets1,
                public string $tTargets2,
                public string $tResults,
            ) {}

            public function sheets(): array
            {
                // ---- Sheet 1: Zielwerte ----
                $headsTargets = [
                    'Methode_id','Methodennummer','Gerät','Zielwert','Einheit','Toleranz',
                    'Anzahl','Mittelwert','Median','VK','UX','ok','ungenügend','Ausreisser','Datum der Berechnung',
                ];
                $mapTargets = fn($r) => [
                    (int) $r->Methode_id,
                    $r->Methodennummer,
                    $r->Geraet,
                    $r->Zielwert,
                    $r->Einheit,
                    $r->Toleranz,
                    $r->Anzahl !== null ? (int) $r->Anzahl : null,
                    $r->Mittelwert,
                    $r->Median,
                    $r->VK,
                    $r->UX,
                    $r->ok !== null ? (int) $r->ok : null,
                    $r->ungenuegend !== null ? (int) $r->ungenuegend : null,
                    $r->Ausreisser !== null ? (int) $r->Ausreisser : null,
                    $r->Datum_Berechnung,
                ];

                $targetsSheet = new class(
                    $this->targets,
                    $this->tTargets1,
                    $this->tTargets2,
                    'Zielwerte',
                    $headsTargets,
                    $mapTargets
                ) implements FromQuery, WithHeadings, WithMapping, ShouldAutoSize, WithTitle, WithEvents {

                    public function __construct(
                        public Builder $query,
                        public string $titleLine1,
                        public string $titleLine2,
                        public string $sheetTab,
                        public array $headings,
                        public \Closure $mapper,
                    ) {}

                    public function query(): Builder { return $this->query; }
                    public function headings(): array { return $this->headings; }
                    public function map($row): array { return ($this->mapper)($row); }
                    public function title(): string { return $this->sheetTab; }

                    public function registerEvents(): array
                    {
                        return [
                            AfterSheet::class => function (AfterSheet $event) {
                                $sheet = $event->sheet->getDelegate();
                                $lastCol = Coordinate::stringFromColumnIndex(count($this->headings));

                                // 2 Titelzeilen
                                $sheet->insertNewRowBefore(1, 2);
                                $sheet->setCellValue('A1', $this->titleLine1);
                                $sheet->mergeCells("A1:{$lastCol}1");
                                $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
                                $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

                                $sheet->setCellValue('A2', $this->titleLine2);
                                $sheet->mergeCells("A2:{$lastCol}2");
                                $sheet->getStyle('A2')->getFont()->setItalic(true)->setSize(11);
                                $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

                                // AutoFilter ab Headings (Zeile 3)
                                $lastRow = $sheet->getHighestRow();
                                $sheet->setAutoFilter("A3:{$lastCol}{$lastRow}");
                                $sheet->freezePane('A4');
                            },
                        ];
                    }
                };

                // ---- Sheet 2: Resultate (mit SI-Spalten) ----
$headsResults = [
    'Adresse','Name','Sample','Wert','Einheit',
    'SI-Wert','SI-Einheit',
    'Zielwert','r',
    'Gerät','Gerätenummer','Zusatzmethode','Methode',
];


$mapResults = fn($r) => [
    $r->Adresse,
    $r->Name,
    (int) $r->Sample,
    $r->Wert,
    $r->Einheit,
    $r->SI_Wert,
    $r->SI_Einheit,
    $r->Zielwert,
    $r->r,                 // bereits auf 2 Stellen gerundet
    $r->Geraet,
    $r->Geraetenummer,
    $r->Zusatzmethode,
    (int) $r->Methode,
];

                $resultsSheet = new class(
                    $this->results,
                    $this->tResults,
                    'Resultate',
                    $headsResults,
                    $mapResults
                ) implements FromQuery, WithHeadings, WithMapping, ShouldAutoSize, WithTitle, WithEvents {

                    public function __construct(
                        public Builder $query,
                        public string $titleLine,
                        public string $sheetTab,
                        public array $headings,
                        public \Closure $mapper,
                    ) {}

                    public function query(): Builder { return $this->query; }
                    public function headings(): array { return $this->headings; }
                    public function map($row): array { return ($this->mapper)($row); }
                    public function title(): string { return $this->sheetTab; }

                    public function registerEvents(): array
                    {
                        return [
                            AfterSheet::class => function (AfterSheet $event) {
                                $sheet = $event->sheet->getDelegate();
                                $lastCol = Coordinate::stringFromColumnIndex(count($this->headings));

                                // 1 Titelzeile
                                $sheet->insertNewRowBefore(1, 1);
                                $sheet->setCellValue('A1', $this->titleLine);
                                $sheet->mergeCells("A1:{$lastCol}1");
                                $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
                                $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

                                // AutoFilter ab Headings (Zeile 2)
                                $lastRow = $sheet->getHighestRow();
                                $sheet->setAutoFilter("A2:{$lastCol}{$lastRow}");
                                $sheet->freezePane('A3');
                            },
                        ];
                    }
                };

                return [$targetsSheet, $resultsSheet];
            }
        },
        $filename,
        ExcelFormat::XLSX




                        );
                    }),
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

            RelationManagers\ResultsRelationManager::class,  
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTargets::route('/'),
            'create' => Pages\CreateTarget::route('/create'),
            'edit' => Pages\EditTarget::route('/{record}/edit'),
        ];
    }
}
