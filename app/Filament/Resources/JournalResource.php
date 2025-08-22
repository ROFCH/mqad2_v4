<?php

namespace App\Filament\Resources;

use Filament\Forms;
use Filament\Tables;
use App\Models\Survey;
use App\Models\Journal;
use Filament\Forms\Form;
use Filament\Tables\Table;
use Filament\Resources\Resource;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;
use App\Filament\Resources\JournalResource\Pages;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use App\Filament\Resources\JournalResource\RelationManagers;

use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Filament\Tables\Actions\Action;


class JournalResource extends Resource
{
    protected static ?string $model = Journal::class;

    protected static ?string $navigationIcon = 'heroicon-o-circle-stack';
    protected static ?string $navigationGroup = 'Daten zur Adresse';
    protected static ?string $navigationLabel = 'Ereignisse';

    protected static ?string $pluralModelLabel = 'Ereignisse';
    protected static ?string $modelLabel = 'Ereignis';

    public static function form(Form $form): Form
    {
        return $form
            ->columns(8)
            ->schema([
                Forms\Components\TextInput::make('survey_id')
                ->label('Ringversuch')
                    ->numeric(),
                Forms\Components\TextInput::make('quarter')
                    ->label('Quartal')
                    ->numeric(),
                Forms\Components\TextInput::make('year')
                    ->label('Jahr')
                    ->numeric(),
                Forms\Components\Select::make('address_id')
                    ->label('Teilnehmer')
                    ->relationship('address', 'name')
                    ->columnStart(1)
                    ->columnSpan(2),
                Forms\Components\Select::make('journal_type_id')
                    ->label('Eintragtyp')
                    ->columnStart(1)
                    ->relationship('journaltype', 'textde'),
                // Forms\Components\TextInput::make('journal_type_id'),    
                Forms\Components\TextInput::make('sample')
                ->label('Probenbezeichnungen')
                    ->columnStart(1)
                    ->columnSpan(4)
                    ->maxLength(50),
                Forms\Components\TextInput::make('remark')
                    ->label('Bemerkungen')
                    ->columnStart(1)
                    ->columnSpan(4)
                    ->maxLength(50),

                Forms\Components\TextInput::make('user')
                    ->label('Benutzerkürzel')
                    ->columnStart(1)
                    ->maxLength(10),
                
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id'),
                Tables\Columns\TextColumn::make('address_id'),
                Tables\Columns\TextColumn::make('address.name')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('journaltype.textde')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('sample')
                    ->searchable(),
                Tables\Columns\TextColumn::make('remark')
                    ->label('Bemerkungen')
                    ->searchable(),

                Tables\Columns\TextColumn::make('quarter')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('user')
                    ->searchable(),
                Tables\Columns\TextColumn::make('year')
                    ->label('Jahr')
                    
                    ->sortable(),
                Tables\Columns\TextColumn::make('survey_id')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

            ])

            ->paginated()
            ->paginationPageOptions([10, 25, 50])

            ->defaultSort('address_id', 'asc')
            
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


            ->headerActions([


                Action::make('exportJournalsExcel')
                    ->label('Ereignisse nach XLS')
                    ->icon('heroicon-o-document-arrow-down')
                    ->form([
                        Forms\Components\Select::make('survey_id')
                            ->label('Ringversuch wählen')
                            ->options(
                                Survey::where('regular', 1)
                                    ->where('status', 1)
                                    ->orderBy('id', 'desc')
                                    ->get()
                                    ->mapWithKeys(fn ($survey) => [
                                        $survey->id => 'RV ' . $survey->year . '/' . $survey->quarter,
                                    ])
                            )
                            ->default(
                                Survey::where('regular', 1)
                                    ->where('status', 1)
                                    ->orderBy('id', 'desc')
                                    ->value('id')
                            )
                            ->required(),
                    ])
                    ->action(function (array $data) {
                        $survey = Survey::find($data['survey_id']);
                        if (!$survey) {
                            abort(404, 'Ringversuch nicht gefunden.');
                        }

                        $title    = 'Ereignisse ' . $survey->year . '-' . $survey->quarter;
                        $dateLine = 'Datum: ' . now()->format('j.n.Y');

                        // --- Tab 1: Zusammenfassung (journal_type_id + textde + Anzahl)
                        $summaryRows = DB::table('journals as j')
                            ->join('journal_types as jt', 'jt.id', '=', 'j.journal_type_id')
                            ->where('j.survey_id', $survey->id)
                            ->groupBy('j.journal_type_id', 'jt.textde')
                            ->orderBy('j.journal_type_id')
                            ->selectRaw('j.journal_type_id as Typ_ID, jt.textde as Typ, COUNT(*) as Anzahl')
                            ->get()
                            ->map(fn($r) => (array) $r);

                        $summarySheet = new class(collect($summaryRows), $title, $dateLine) implements
                            FromCollection, WithHeadings, ShouldAutoSize, WithCustomStartCell, WithEvents, WithTitle {

                            public function __construct(
                                public Collection $rows,
                                public string $titleText,
                                public string $dateText
                            ) {}

                            public function title(): string { return 'Zusammenfassung'; }

                            public function collection(): Collection { return $this->rows; }

                            public function headings(): array { return ['Typ_ID', 'Typ', 'Anzahl']; }

                            public function startCell(): string { return 'A3'; }

                            public function registerEvents(): array
                            {
                                return [
                                    \Maatwebsite\Excel\Events\AfterSheet::class =>
                                        function (\Maatwebsite\Excel\Events\AfterSheet $event) {
                                            $sheet = $event->sheet->getDelegate();
                                            $lastColumn = Coordinate::stringFromColumnIndex(count($this->headings()));

                                            // Titel + Datum
                                            $sheet->setCellValue('A1', $this->titleText);
                                            $sheet->mergeCells("A1:{$lastColumn}1");
                                            $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
                                            $sheet->getStyle('A1')->getAlignment()
                                                ->setHorizontal(Alignment::HORIZONTAL_LEFT)
                                                ->setVertical(Alignment::VERTICAL_CENTER);
                                            $sheet->setCellValue('A2', $this->dateText);

                                            // Header fett
                                            $sheet->getStyle("A3:{$lastColumn}3")->getFont()->setBold(true);

                                            // AutoFilter + Freeze Pane
                                            $sheet->setAutoFilter("A3:{$lastColumn}3");
                                            $sheet->freezePane('A4');

                                            $sheet->getRowDimension(1)->setRowHeight(22);
                                        },
                                ];
                            }
                        };

                        // --- Tab 2: Ereignisse (alle Einträge ohne Typ 4 und 14; MIT journal_type_id vor Text)
                        $detailRows = DB::table('journals as j')
                            ->join('journal_types as jt', 'jt.id', '=', 'j.journal_type_id')
                            ->where('j.survey_id', $survey->id)
                            ->whereNotIn('j.journal_type_id', [4, 14])
                            ->orderBy('j.journal_type_id')
                            ->select([
                                'j.journal_type_id as Typ_ID',
                                DB::raw('jt.textde as Typ'),
                                'j.sample as Sample',
                                'j.remark as Remark',
                                'j.user as User',
                                'j.survey_id as Survey_ID',
                            ])
                            ->get()
                            ->map(fn($r) => (array) $r);

                        $detailSheet = new class(collect($detailRows), $title, $dateLine) implements
                            FromCollection, WithHeadings, ShouldAutoSize, WithCustomStartCell, WithEvents, WithTitle {

                            public function __construct(
                                public Collection $rows,
                                public string $titleText,
                                public string $dateText
                            ) {}

                            public function title(): string { return 'Ereignisse'; } // <-- gewünschter Tab-Name

                            public function collection(): Collection { return $this->rows; }

                            public function headings(): array
                            {
                                return ['Typ_ID', 'Typ', 'Sample', 'Remark', 'User', 'Survey_ID'];
                            }

                            public function startCell(): string { return 'A3'; }

                            public function registerEvents(): array
                            {
                                return [
                                    \Maatwebsite\Excel\Events\AfterSheet::class =>
                                        function (\Maatwebsite\Excel\Events\AfterSheet $event) {
                                            $sheet = $event->sheet->getDelegate();
                                            $lastColumn = Coordinate::stringFromColumnIndex(count($this->headings()));

                                            // Titel + Datum
                                            $sheet->setCellValue('A1', $this->titleText);
                                            $sheet->mergeCells("A1:{$lastColumn}1");
                                            $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
                                            $sheet->getStyle('A1')->getAlignment()
                                                ->setHorizontal(Alignment::HORIZONTAL_LEFT)
                                                ->setVertical(Alignment::VERTICAL_CENTER);
                                            $sheet->setCellValue('A2', $this->dateText);

                                            // Header fett
                                            $sheet->getStyle("A3:{$lastColumn}3")->getFont()->setBold(true);

                                            // AutoFilter + Freeze Pane
                                            $sheet->setAutoFilter("A3:{$lastColumn}3");
                                            $sheet->freezePane('A4');

                                            $sheet->getRowDimension(1)->setRowHeight(22);
                                        },
                                ];
                            }
                        };

                        // Export mit zwei Sheets
                        $export = new class($summarySheet, $detailSheet) implements \Maatwebsite\Excel\Concerns\WithMultipleSheets {
                            public function __construct(public $sheet1, public $sheet2) {}
                            public function sheets(): array { return [$this->sheet1, $this->sheet2]; }
                        };

                        $filename = 'journals_' . $survey->year . '-' . $survey->quarter . '_' . now()->format('mdHi') . '.xlsx';
                        return Excel::download($export, $filename, ExcelFormat::XLSX);
                    }),


            ])

            ->actions([
                Tables\Actions\EditAction::make(),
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
            'index' => Pages\ListJournals::route('/'),
            'create' => Pages\CreateJournal::route('/create'),
            'edit' => Pages\EditJournal::route('/{record}/edit'),
        ];
    }
}
