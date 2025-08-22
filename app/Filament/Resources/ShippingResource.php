<?php

namespace App\Filament\Resources;

use Filament\Forms;
use Filament\Tables;
use App\Models\Survey;
use App\Models\Shipping;
use Filament\Forms\Form;
use Filament\Tables\Table;
use Filament\Resources\Resource;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;
use App\Filament\Resources\ShippingResource\Pages;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use App\Filament\Resources\ShippingResource\RelationManagers;


use Maatwebsite\Excel\Facades\Excel;
use Carbon\Carbon;

// Excel Concerns
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Events\AfterSheet;

class ShippingResource extends Resource
{
    protected static ?string $model = Shipping::class;

    protected static ?string $navigationIcon = 'heroicon-o-circle-stack';
    protected static ?string $navigationGroup = 'Daten zur Adresse';
    protected static ?string $navigationLabel = 'Versandinformationen';

    protected static ?string $pluralModelLabel = 'Versandinformationen';
    protected static ?string $modelLabel = 'Versandinformation';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                // Forms\Components\Select::make('address_id')
                //     ->relationship('address', 'name'),
                // Forms\Components\TextInput::make('shipType.textde')
                //     ->Label('Termin'),
                Forms\Components\Select::make('ship_format_id')
                    ->relationship('ship_format', 'textde'),
                Forms\Components\Select::make('language_id')
                    ->relationship('language', 'id'),
                Forms\Components\TextInput::make('priority')
                    ->numeric(),
                Forms\Components\TextInput::make('material')
                    ->numeric(),
                Forms\Components\TextInput::make('amount')
                    ->numeric(),
                Forms\Components\TextInput::make('note')
                    ->maxLength(100),
                Forms\Components\TextInput::make('weight')
                    ->numeric(),
                Forms\Components\TextInput::make('grp')
                    ->numeric(),
                Forms\Components\TextInput::make('lot')
                    ->numeric(),
                Forms\Components\TextInput::make('packing')
                    ->numeric(),

                Forms\Components\TextInput::make('year')
                    ->numeric(),
                Forms\Components\TextInput::make('quarter')
                    ->numeric(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('address.name')
                    ->numeric()
                    ->sortable(),

                Tables\Columns\TextColumn::make('ship_format.textde')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('language_id')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('priority')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('material')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('amount')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('note')
                    ->searchable(),
                Tables\Columns\TextColumn::make('weight')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('grp')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('lot')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('packing')
                    ->numeric()
                    ->sortable(),

                Tables\Columns\TextColumn::make('year')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('quarter')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])

            ->paginated()
            ->paginationPageOptions([10, 25, 50])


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
                Tables\Actions\Action::make('exportShippingsExcel')
                    ->label('Adressliste Versand XLS')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('success')
                    // Auswahl der Survey über ein kleines Modal
                        ->form([
        Forms\Components\Select::make('survey_id')
            ->label('Ringversuch')
            ->required()
            ->searchable()
            ->preload()
            ->options(function () {
                return Survey::query()
                    ->where('status', 1) // nur aktive
                    ->orderByDesc('year')
                    ->orderByDesc('quarter')
                    ->orderByRaw('suffix IS NOT NULL')
                    ->orderByDesc('suffix')
                    ->get()
                    ->mapWithKeys(function ($s) {
                        $label = trim($s->year . '-' . $s->quarter . ' ' . ($s->suffix ?? '')) . ' (' . $s->id . ')';
                        return [$s->id => $label];
                    })
                    ->toArray();
            })
            ->default(function () {
                return Survey::query()
                    ->where('status', 1)
                    ->orderByDesc('year')
                    ->orderByDesc('quarter')
                    ->orderByRaw('suffix IS NOT NULL')
                    ->orderByDesc('suffix')
                    ->value('id'); // neuester Survey
            }),
                    ])
                    ->modalSubmitActionLabel('XLS erstellen') 
                    ->action(function (array $data) {
                        $survey = Survey::findOrFail($data['survey_id']);

                        $titlePart = trim($survey->year . '-' . $survey->quarter . ' ' . ($survey->suffix ?? '')) . ' (' . $survey->id . ')';
                        $sheetTitle = 'Adressliste Versand ' . $titlePart;
                        $filename   = $sheetTitle . '_' . Carbon::now('Europe/Zurich')->format('Y-m-d') . '.xlsx';

                        // Daten für genau diese survey_id
                        $rows = Shipping::query()
                            ->where('shippings.survey_id', $survey->id)
                            ->join('addresses', 'addresses.id', '=', 'shippings.address_id')
                            ->select([
                                // Teilnehmernummer (addresses.id)
                                'addresses.id as participant_id',
                                // Name, Adresse1, Adresse2, PLZ, Ort, Land, Mail, Sprache, Gruppe, Labortyp
                                'addresses.name',
                                'addresses.address',
                                'addresses.address2',
                                'addresses.postal_code',
                                'addresses.city',
                                'addresses.country',
                                'addresses.mail',
                                'addresses.language_id',
                                'addresses.lab_group_id',
                                'addresses.lab_type_id',
                                // lot, Proben(note), Versandtyp, Anzahl
                                'shippings.lot',
                                'shippings.note',
                                'shippings.ship_format_id',
                                'shippings.amount',
                            ])
                            // sinnvolle Sortierung im Export: Teilnehmernummer, Name
                            ->orderBy('addresses.id')
                            ->orderBy('addresses.name')
                            ->get();

                        // Anonyme Export-Klasse
                        $export = new class($rows, $sheetTitle) implements
                            FromCollection,
                            WithHeadings,
                            WithMapping,
                            ShouldAutoSize,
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

                            // Headings ab Zeile 3 (Zeile 1: Titel, Zeile 2: Datum)
                            public function startCell(): string
                            {
                                return 'A3';
                            }

                            public function headings(): array
                            {
                                return [
                                    'Tnr',              // addresses.id
                                    'Name',             // addresses.name
                                    'Adresse1',         // addresses.address
                                    'Adresse2',         // addresses.address2
                                    'PLZ',              // addresses.postal_code
                                    'Ort',              // addresses.city
                                    'Land',             // addresses.country
                                    'Mail',             // addresses.mail
                                    'Sprache',          // addresses.language_id
                                    'Gruppe',           // addresses.lab_group_id
                                    'Labortyp',         // addresses.lab_type_id
                                    'Lot',              // shippings.lot
                                    'Proben',           // shippings.note
                                    'Versandtyp',       // shippings.ship_format_id
                                    'Anzahl',           // shippings.amount
                                ];
                            }

                            public function map($row): array
                            {
                                return [
                                    $row->participant_id,
                                    $row->name,
                                    $row->address,
                                    $row->address2,
                                    $row->postal_code,
                                    $row->city,
                                    $row->country,
                                    $row->mail,
                                    $row->language_id,
                                    $row->lab_group_id,
                                    $row->lab_type_id,
                                    $row->lot,
                                    $row->note,
                                    $row->ship_format_id,
                                    $row->amount,
                                ];
                            }

                            public function registerEvents(): array
                            {
                                return [
                                    AfterSheet::class => function (AfterSheet $event) {
                                        $sheet   = $event->sheet->getDelegate();
                                        $lastCol = 'O'; // 15 Spalten: A..O

                                        // Titel & Datum (Zeile 1 & 2)
                                        $sheet->mergeCells("A1:{$lastCol}1");
                                        $sheet->mergeCells("A2:{$lastCol}2");

                                        $sheet->setCellValue('A1', $this->sheetTitle);
                                        $sheet->setCellValue('A2', Carbon::now('Europe/Zurich')->format('d.m.Y'));

                                        // Styles
                                        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
                                        $sheet->getStyle('A2')->getFont()->setItalic(true);
                                        $sheet->getRowDimension(1)->setRowHeight(22);
                                        $sheet->getRowDimension(2)->setRowHeight(18);

                                        // Headings (Zeile 3) fett
                                        $sheet->getStyle("A3:{$lastCol}3")->getFont()->setBold(true);

                                        // Freeze Pane unter Überschriften
                                        $sheet->freezePane('A4');

                                        // AutoFilter über gesamten Datenbereich
                                        $lastRow = $sheet->getHighestRow();
                                        $sheet->setAutoFilter("A3:{$lastCol}{$lastRow}");

                                        $sheet->getColumnDimension('B')->setAutoSize(false);
                                        $sheet->getColumnDimension('B')->setWidth(40);

                                        $sheet->getColumnDimension('C')->setAutoSize(false);
                                        $sheet->getColumnDimension('C')->setWidth(40);
                                        $sheet->getColumnDimension('D')->setAutoSize(false);
                                        $sheet->getColumnDimension('D')->setWidth(40);
                                        $sheet->getColumnDimension('H')->setAutoSize(false);
                                        $sheet->getColumnDimension('H')->setWidth(40);

                                        // --- NEU: Spalte Note (z. B. M = 13. Spalte) schmaler + WrapText ---
                                        $sheet->getColumnDimension('M')->setAutoSize(false);
                                        $sheet->getColumnDimension('M')->setWidth(60); // Breite fix auf 30
                                        $sheet->getStyle("M4:M{$lastRow}")
                                            ->getAlignment()
                                            ->setWrapText(true)
                                            ->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_TOP);

                                        // Optional: Höhe der Zeilen automatisch anpassen
                                        for ($r = 4; $r <= $lastRow; $r++) {
                                            $sheet->getRowDimension($r)->setRowHeight(-1);
                                        }


                                        // Optional: Blattname
                                        $sheet->setTitle('Adressliste');
                                    },
                                ];
                            }
                        };

                        return Excel::download($export, $filename);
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
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListShippings::route('/'),
            'create' => Pages\CreateShipping::route('/create'),
            'edit' => Pages\EditShipping::route('/{record}/edit'),
        ];
    }
}
