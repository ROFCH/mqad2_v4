<?php

namespace App\Filament\Resources;

use Carbon\Carbon;
use Filament\Forms;
use Filament\Tables;
use App\Models\Survey;
use Filament\Forms\Form;
use Filament\Tables\Table;
use App\Models\Subscription;
use Filament\Resources\Resource;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Filament\Tables\Actions\Action;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Database\Eloquent\Model;
use Filament\Tables\Actions\ExportAction;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Excel as ExcelFormat;
use App\Filament\Exports\SubscriptionExporter;

use Illuminate\Database\Eloquent\SoftDeletingScope;
use App\Filament\Resources\SubscriptionResource\Pages;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use App\Filament\Resources\SubscriptionResource\RelationManagers;
use Filament\Notifications\Notification;

class SubscriptionResource extends Resource
{
    protected static ?string $model = Subscription::class;

    protected static ?string $navigationIcon = 'heroicon-o-circle-stack';
    protected static ?string $navigationGroup = 'Daten zur Adresse';
    protected static ?string $navigationLabel = 'Bestellungen';

    protected static ?string $pluralModelLabel = 'Bestellungen';
    protected static ?string $modelLabel = 'Bestellung';

    public static function form(Form $form): Form
    {
        return $form
        ->columns(2)
            ->schema([
                // Forms\Components\Select::make('address_id')
                //     ->relationship('address', 'name'),

                // Forms\Components\TextInput::make('address_id')
                //     ->label('Teilnehmernummer')
                //     ->readOnly()
                //     ->disabled(),
                Forms\Components\Select::make('address_id')
                ->label('Teilnehmernummer + Name')
                ->relationship(name: 'address', titleAttribute: 'id')
                ->getOptionLabelFromRecordUsing(fn (Model $record) => "{$record->id} - {$record->name}")
                ->disabled(),   
                Forms\Components\Select::make('product_id')
                    ->ColumnStart(1)
                    ->label('Probe')
                    ->required()
                    ->preload()
                    ->relationship(
                        name:'product',
                        titleAttribute: 'code',
                        modifyQueryUsing: fn (Builder $query) => $query->where('sample',">",0)->orderBy('code'))
                    ->getOptionLabelFromRecordUsing(fn (Model $record) => "{$record->code} {$record->textde}"),
                Forms\Components\TextInput::make('sample_quantity')
                    ->label('Anzahl'),
                //Forms\Components\DateTimePicker::make('inscription_date'),
                Forms\Components\TextInput::make('start_year')
                    ->default(date("Y"))
                    ->label('Beginn Jahr'),
                Forms\Components\TextInput::make('stop_year')
                    ->label('End Jahr'),    
                Forms\Components\TextInput::make('start_quarter')
                    ->label('Beginn Quartal'),
                //Forms\Components\DateTimePicker::make('termination_date'),

                Forms\Components\TextInput::make('stop_quarter')
                    ->label('End Quartal'),
                Forms\Components\Checkbox::make('free')
                    ->label('gratis')
                    ->default(false),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([

                Tables\Columns\TextColumn::make('address_id')
                    ->label('Tnr')
                    ->searchable(),
                Tables\Columns\TextColumn::make('address.name')
                    ->label('Teilnehmer')
                    ->sortable(),
                Tables\Columns\TextColumn::make('product.code')
                    ->label('Probe')
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('sample_quantity')
                    ->label('Anzahl')
                    ->sortable(),
                // Tables\Columns\TextColumn::make('inscription_date')
                //     ->dateTime()
                //     ->sortable(),
                Tables\Columns\TextColumn::make('start_year')
                    ->label('Beginn Jahr'),
                Tables\Columns\TextColumn::make('start_quarter')
                    ->label('Beginn Quartal'),
                // Tables\Columns\TextColumn::make('termination_date')
                //     ->dateTime()
                //     ->sortable(),
                Tables\Columns\TextColumn::make('stop_year')
                     ->label('End Jahr'),
                Tables\Columns\TextColumn::make('stop_quarter')
                    ->label('End Quartal'),
                Tables\Columns\CheckboxColumn::make('free')
                    ->label('gratis'),
                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])

            ->paginated()
            ->paginationPageOptions([10, 25, 50])

            ->filters([
                Tables\Filters\Filter::make('Aktuelles Jahr')->query(
                    function (Builder $query): Builder {
                        //return $query->where('year',date("Y"));
                        return $query->where('stop_year',0)->orWhere('stop_year','>=',date("Y"));
                    }
                ) ->label('Aktuelles Jahr')
                ->default(),



                SelectFilter::make('product_id')
                    ->label('Bestellte Probe')
                    //->relationship('product', 'id')
                    ->relationship('product', 'id', fn (Builder $query): Builder => $query->orderBy('code', 'asc'))
                    ->searchable()
                    ->preload()
                    ->getOptionLabelFromRecordUsing(fn (Model $record) => "{$record->code} - {$record->textde} - ({$record->id}) ")
                    ->optionsLimit(1000),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])

            ->headerActions([
                ExportAction::make()->exporter(SubscriptionExporter::class),

Action::make('exportExcel')
    ->label('Umsatz nach XLS')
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
        $survey = Survey::find($data['survey_id']);

        if (!$survey) {
            abort(404, 'Ringversuch nicht gefunden.');
        }

        $rva = $survey->year * 100 + $survey->quarter;

        $results = DB::select(
            <<<SQL
            SELECT 
                p.code AS Programm,
                p.textde AS Bezeichnung,
                COUNT(p.code) AS Teilnehmer,
                CAST(SUM(s.sample_quantity) AS SIGNED) AS Proben,
                CAST(
                    CASE 
                        WHEN s.product_id = 32 THEN p.price
                        ELSE p.price * 4
                    END AS SIGNED
                ) AS Preis,
                CAST(SUM(s.free) AS SIGNED) AS gratis,
                CAST(
                    SUM(
                        CASE 
                            WHEN s.free = 0 THEN 
                                s.sample_quantity * 
                                CASE 
                                    WHEN s.product_id = 32 THEN p.price
                                    ELSE p.price * 4
                                END
                            ELSE 0
                        END
                    ) AS SIGNED
                ) AS umsatz
            FROM subscriptions s
            JOIN products p ON s.product_id = p.id
            WHERE (? >= ((s.start_year * 100) + s.start_quarter))
              AND (? <= ((s.stop_year * 100) + s.stop_quarter) OR s.stop_year = 0)
            GROUP BY p.code, p.textde, Preis
            ORDER BY p.code
            SQL,
            [$rva, $rva]
        );

        $collection = collect($results)->map(fn ($row) => (array) $row);

        $filename = 'bestell_' . $rva . '_' . now()->format('mdHi') . '.xlsx';

        $title = 'Umsätze ' . $survey->year . '-' . $survey->quarter;
        $dateLine = 'Datum: ' . now()->format('j.n.Y');

        return Excel::download(new class($collection, $title, $dateLine) implements 
            \Maatwebsite\Excel\Concerns\FromCollection,
            \Maatwebsite\Excel\Concerns\WithHeadings,
            \Maatwebsite\Excel\Concerns\ShouldAutoSize,
            \Maatwebsite\Excel\Concerns\WithCustomStartCell,
            \Maatwebsite\Excel\Concerns\WithEvents {

            public function __construct(
                public \Illuminate\Support\Collection $rows,
                public string $title,
                public string $dateLine
            ) {}

            /** Anzahl Spalten anhand der Headings */
            private int $columnCount = 7;

            public function collection(): \Illuminate\Support\Collection
            {
                return $this->rows;
            }

            public function headings(): array
            {
                return ['Programm', 'Bezeichnung', 'Teilnehmer', 'Proben', 'Preis', 'gratis', 'umsatz'];
            }

            /** Headings ab Zeile 3 beginnen */
            public function startCell(): string
            {
                return 'A3';
            }

            public function registerEvents(): array
            {
                return [
                    \Maatwebsite\Excel\Events\AfterSheet::class => function (\Maatwebsite\Excel\Events\AfterSheet $event) {
                        $sheet = $event->sheet->getDelegate();

                        // Spaltenbereich dynamisch bestimmen (A bis letzte Spalte)
                        $lastColumn = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($this->columnCount);

                        // Titel in A1, über alle Spalten zusammenführen
                        $sheet->setCellValue('A1', $this->title);
                        $sheet->mergeCells("A1:{$lastColumn}1");
                        $sheet->getStyle("A1")->getFont()->setBold(true)->setSize(14);
                        $sheet->getStyle("A1")->getAlignment()
                            ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT)
                            ->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER);

                        // Datum in A2
                        $sheet->setCellValue('A2', $this->dateLine);

                        // Header fett
                        $sheet->getStyle("A3:{$lastColumn}3")->getFont()->setBold(true);

                        // AutoFilter über Headerzeile
                        $sheet->setAutoFilter("A3:{$lastColumn}3");

                        // Freeze Pane unterhalb der Headerzeile
                        $sheet->freezePane('A4');

                        // Optional: Zeilenhöhe Titel etwas größer
                        $sheet->getRowDimension(1)->setRowHeight(22);
                    },
                ];
            }
        }, $filename, \Maatwebsite\Excel\Excel::XLSX);
    })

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
            'index' => Pages\ListSubscriptions::route('/'),
            'create' => Pages\CreateSubscription::route('/create'),
            'edit' => Pages\EditSubscription::route('/{record}/edit'),
        ];
    }
}
