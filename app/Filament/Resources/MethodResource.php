<?php

namespace App\Filament\Resources;

use Carbon\Carbon;
use Filament\Forms;
use Filament\Tables;
use App\Models\Method;
use Filament\Forms\Form;
use App\Models\Substance;
use App\Models\Instrument;
use Filament\Tables\Table;
use Filament\Resources\Resource;
use Maatwebsite\Excel\Facades\Excel;
use Filament\Forms\Components\Select;
use Illuminate\Database\Eloquent\Model;
use App\Filament\Exports\MethodExporter;


use Maatwebsite\Excel\Events\AfterSheet;
use Filament\Tables\Actions\ExportAction;

// Excel Concerns
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use App\Filament\Resources\MethodResource\Pages;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use App\Filament\Resources\MethodResource\RelationManagers;

class MethodResource extends Resource
{
    protected static ?string $model = Method::class;

    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';
    protected static ?string $navigationGroup = 'Einstellungen Resultate';
    protected static ?string $navigationLabel = 'Methoden';

    protected static ?string $pluralModelLabel = 'Methoden';
    protected static ?string $modelLabel = 'Methode';

    public static function form(Form $form): Form
    {
        return $form
            ->columns(4)
            ->schema([
                Forms\Components\TextInput::make('id')
                    ->label('Methoden Index')
                    ->helperText('Datenbank-Nummer, wird automatisch vergeben')
                    ->disabled(),

                Forms\Components\TextInput::make('number')
                    ->label('Methodennummer')
                    ->numeric()
                    ->helperText('Bitte immer kontrollieren, ob eine Nummer nicht schon vergeben ist'),


                Select::make('substance_id')
                    ->label('Substanz')
                    ->columnSpan(2)
                    ->columnStart(1)
                    ->relationship('substance', 'textde') // für FK-Bindung
                    ->preload()
                    ->searchable()
                    ->optionsLimit(1000)

                    // 1) Dropdown-/Preload-Labels (Record -> Label)
                    ->getOptionLabelFromRecordUsing(fn (Model $r) => "{$r->id} ({$r->textde})")

                    // 2) Suchergebnisse (Array id => Label)
                    ->getSearchResultsUsing(function (string $search): array {
                        return Substance::query()
                            ->where(function ($q) use ($search) {
                                $q->where('textde', 'like', "%{$search}%");
                                if (is_numeric($search)) {
                                    $q->orWhere('id', (int) $search);
                                }
                            })
                            ->orderBy('textde')
                            ->limit(50)
                            ->get()
                            ->mapWithKeys(fn ($r) => [$r->id => "{$r->id} ({$r->textde})"])
                            ->toArray();
                    })

                    // 3) Anzeige des ausgewählten Werts (Chip/Value -> Label)
                    ->getOptionLabelUsing(function ($value): ?string {
                        $r = Substance::find($value);
                        return $r ? "{$r->id} ({$r->textde})" : null;
                    }),

                    
                    Select::make('instrument_id')
                        ->label('Gerät')
                        ->columnSpan(2)
                        ->columnStart(1)
                        // Beziehung bleibt – Title-Attribut ist hier egal, weil wir Labels/Suche selbst setzen
                        ->relationship('instrument', 'textde')
                        ->preload()
                        ->searchable()
                        ->optionsLimit(1000)

                        // 1) Labels für geladene Optionen (Record -> Label)
                        ->getOptionLabelFromRecordUsing(fn (Model $r) => "{$r->id} ({$r->textde})")

                        // 2) Eigene Suche: ID ODER Text
                        ->getSearchResultsUsing(function (string $search): array {
                            return Instrument::query()
                                ->where(function ($q) use ($search) {
                                    $q->where('textde', 'like', "%{$search}%");
                                    if (is_numeric($search)) {
                                        $q->orWhere('id', (int) $search);
                                    }
                                })
                                ->orderBy('textde')
                                ->limit(50)
                                ->get()
                                ->mapWithKeys(fn ($r) => [$r->id => "{$r->id} ({$r->textde})"])
                                ->toArray();
                        })

                        // 3) Label für den ausgewählten Wert
                        ->getOptionLabelUsing(function ($value): ?string {
                            $r = Instrument::find($value);
                            return $r ? "{$r->id} ({$r->textde})" : null;
                        }),

                    Forms\Components\Toggle::make('protocol')
                    ->columnstart(1)
                    ->label("Auflisting im Protokoll")
                    ->helperText('Bei B09 kann man damit Antibiotika ausschliessen')
                    ->default(1)
                    ,   
                
                    Forms\Components\TextInput::make('sort_protocol')
                    ->label("Sortierung Protokoll")
                    ->helperText('Sortierung innerhalb der gleichen Substanz')
                    ->numeric()
                    ->default(1),
                
 

                    Forms\Components\TextInput::make('substancede')
                    ->columnStart(1)
                    ->label("Substanz intern, alt"),      

                    Forms\Components\TextInput::make('instrumentde')
                    ->label("Gerät intern, alt"),   


            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('substance.product.code')
                    ->label('Probe')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('id')
                    ->label('Methoden Index')
                    ->sortable()
                    ->searchable()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('number')
                    ->label('Methodennummer')
                    ->sortable()
                    ->searchable(),

                Tables\Columns\TextColumn::make('substance.textde')
                    ->label('Substanz')
                    ->numeric()
                    ->sortable()
                    ->searchable(),

                Tables\Columns\TextColumn::make('instrument.textde')
                    ->label('Gerät')
                    ->numeric()
                    ->sortable()
                    ->searchable(),
                


                Tables\Columns\TextColumn::make('sort_protocol')
                    ->label('Sortierung im Protokoll')
                    ,
                Tables\Columns\ToggleColumn::make('protocol')
                    ->label('Erscheint im Protokoll'),

                Tables\Columns\TextColumn::make('updated_at')
                    ->date()
                    ->toggleable(isToggledHiddenByDefault: true),

            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])

            ->headerActions([
                //ExportAction::make()->exporter(MethodExporter::class),

                Tables\Actions\Action::make('excelMethodenliste')
                    ->label('Methodenliste XLS')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('success')
                    ->action(function () {
                        $rows = Method::query()
                            ->with(['substance.product', 'instrument'])
                            ->orderByRaw('COALESCE(products.code, "")')   // Probe
                            ->orderByRaw('COALESCE(substances.textde, "")') // Substanz
                            ->orderByRaw('COALESCE(instruments.textde, "")') // Gerät
                            ->join('substances', 'methods.substance_id', '=', 'substances.id')
                            ->leftJoin('products', 'substances.product_id', '=', 'products.id')
                            ->leftJoin('instruments', 'methods.instrument_id', '=', 'instruments.id')
                            ->select('methods.*') // wichtig, sonst überschreibt das Join deine Columns
                            ->get();

                        $filename = 'Methodenliste_' . Carbon::now('Europe/Zurich')->format('Y-m-d') . '.xlsx';

                        $export = new class($rows) implements
                            FromCollection,
                            WithHeadings,
                            WithMapping,
                            ShouldAutoSize,
                            WithEvents,
                            WithCustomStartCell
                        {
                            public function __construct(protected $rows) {}

                            public function collection()
                            {
                                return $this->rows;
                            }

                            // Headings sollen in ZEILE 3 erscheinen:
                            public function startCell(): string
                            {
                                return 'A3';
                            }

                            public function headings(): array
                            {
                                return [
                                    'Probe',
                                    'Methodennummer',
                                    'Substanz',
                                    'Gerät',
                                    'Methodenindex',
                                    'Substanzindex',
                                    'Geräteindex',
                                ];
                            }

                            public function map($method): array
                            {
                                return [
                                    $method->substance?->product?->code ?? '',
                                    $method->number ?? '',
                                    $method->substance?->textde ?? '',
                                    $method->instrument?->textde ?? '',
                                    $method->id,
                                    $method->substance_id,
                                    $method->instrument_id,
                                ];
                            }

                            public function registerEvents(): array
                            {
                                return [
                                    AfterSheet::class => function (AfterSheet $event) {
                                        $sheet   = $event->sheet->getDelegate();
                                        $lastCol = 'G'; // 7 Spalten: A..G

                                        // Titel (Z1) & Datum (Z2)
                                        $sheet->mergeCells("A1:{$lastCol}1");
                                        $sheet->mergeCells("A2:{$lastCol}2");
                                        $sheet->setCellValue('A1', 'Methodenliste');
                                        $sheet->setCellValue('A2', Carbon::now('Europe/Zurich')->format('d.m.Y'));

                                        // Styles
                                        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
                                        $sheet->getStyle('A2')->getFont()->setItalic(true);
                                        $sheet->getRowDimension(1)->setRowHeight(22);
                                        $sheet->getRowDimension(2)->setRowHeight(18);

                                        // Headings (Zeile 3) fett
                                        $sheet->getStyle("A3:{$lastCol}3")->getFont()->setBold(true);

                                        // Freeze Pane unter den Headings
                                        $sheet->freezePane('A4');

                                        // AutoFilter über Headings + alle Datenzeilen
                                        $lastRow = $sheet->getHighestRow();
                                        $sheet->setAutoFilter("A3:{$lastCol}{$lastRow}");

                                        // Optional: Blattname
                                        $sheet->setTitle('Methodenliste');
                                    },
                                ];
                            }
                        };

                        return Excel::download($export, $filename);
                    }),


        ])

            ->bulkActions([
                // Tables\Actions\BulkActionGroup::make([
                //     Tables\Actions\DeleteBulkAction::make(),
                // ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\ResultsRelationManager::class,
            RelationManagers\ProtocolsRelationManager::class,
            
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListMethods::route('/'),
            'create' => Pages\CreateMethod::route('/create'),
            'edit' => Pages\EditMethod::route('/{record}/edit'),
        ];
    }
}
