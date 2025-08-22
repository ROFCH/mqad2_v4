<?php

namespace App\Filament\Resources;

use Filament\Forms;
use Filament\Tables;
use App\Models\Address;
use Filament\Forms\Form;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use Filament\Resources\Resource;
use Illuminate\Support\HtmlString;
use Filament\Forms\Components\Tabs;
use Filament\Tables\Filters\Filter;
use Filament\Forms\Components\Fieldset;
use Illuminate\Database\Eloquent\Model;
use Filament\Notifications\Notification;
use App\Filament\Exports\AddressExporter;
use Filament\Tables\Actions\ExportAction;
use Illuminate\Database\Eloquent\Builder;
use Filament\Forms\Components\Placeholder;
use App\Filament\Resources\AddressResource\Pages;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use App\Filament\Resources\AddressResource\RelationManagers;

class AddressResource extends Resource
{
    protected static ?string $model = Address::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-office-2';
    protected static ?string $navigationLabel = 'Adressen';

    protected static ?string $pluralModelLabel = 'Adressen';
    protected static ?string $modelLabel = 'Adresse';

    public static function canDelete(Model $record): bool
        {
            return false;
        }



    public static function form(Form $form): Form



    
    {
        return $form

            ->schema([

                Placeholder::make('participant_info')
                    ->hiddenLabel()
                    ->content(function (?Model $record): HtmlString {
                        if (!$record) return new HtmlString('');
                        $html = "<span class='text-xl font-bold'>{$record->id} – {$record->name} – {$record->city}</span>";
                        return new HtmlString($html);
                    }),

                Tabs::make('Tabs')
                    ->columnSpanFull()
                    ->tabs([
                        // Tabs\Tab::make('Basis')
                        //     ->columns(columns: 8)
                        //     ->schema([

                        //         Forms\Components\TextInput::make('id')
                        //             ->readOnly()
                        //             ->extraInputAttributes([
                        //                 'class' => 'text-black font-bold',
                        //             ]),

                        //         Forms\Components\TextInput::make('salutation')
                        //             ->label('Anrede')
                        //             ->maxLength(80),
                        //         Forms\Components\TextInput::make('name')
                        //             ->columnStart(1)
                        //             ->columnSpan(4)
                        //             ->maxLength(80)
                        //             ->required(),
                        //         Forms\Components\TextInput::make('address')
                        //             ->label('Zusatz zum Namen')
                        //             ->columnSpan(4),
                        //         Forms\Components\TextInput::make('address2')
                        //             ->label('Adresse Strasse + Nummer')
                        //             ->ColumnStart(1)
                        //             ->columnSpan(4)
                        //             ->maxLength(80),
                        //         Forms\Components\TextInput::make('country')
                        //             ->label('Land')
                        //             ->default('CH')
                        //             ->maxLength(10),
                        //         Forms\Components\TextInput::make('postal_code')
                        //             ->label('Postleitzahl')
                        //             ->maxLength(20),
                        //         Forms\Components\TextInput::make('city')
                        //             ->label('Stadt')
                        //             ->columnSpan(2)
                        //             ->maxLength(80),
                        //         Forms\Components\TextInput::make('phone')
                        //             ->label('Telefon')
                        //             ->tel()
                        //             ->maxLength(20),
                        //         Forms\Components\TextInput::make('mail')
                        //             ->label('E-Mail')
                        //             ->columnSpan(2)
                        //             ->maxLength(80),
                        //         Forms\Components\TextInput::make('contact')
                        //             ->label('Kontaktperson')
                        //             ->columnSpan(1)
                        //             ->maxLength(50),

                        //         Forms\Components\Textarea::make('remarks')
                        //             ->columnStart(1)
                        //             ->label('Bemerkungen')
                        //             ->maxLength(500)
                        //             ->rows(2)
                        //             ->columnSpanFull(),


                        //     ]),

Tabs\Tab::make('Basis')
    ->schema([
        Forms\Components\Grid::make([
            'default' => 1,
            'md' => 2,   // ab md: zwei Spalten
        ])
        ->schema([

            // LINKE SPALTE: Adressfelder
            Forms\Components\Group::make()
                ->schema([




                    Forms\Components\TextInput::make('salutation')
                        ->label('Anrede')
                        ->maxLength(80),

                    Forms\Components\TextInput::make('name')
                        ->label('Name')
                        ->maxLength(80)
                        ->required(),

                    Forms\Components\TextInput::make('address')
                        ->label('Zusatz zum Namen'),

                    Forms\Components\TextInput::make('address2')
                        ->label('Adresse Strasse + Nummer')
                        ->maxLength(80),


Forms\Components\Grid::make(7) // insg. 7 Spalten
    ->schema([
        Forms\Components\TextInput::make('country')
            ->label('Land')
            ->maxLength(2)        // nur 2 Zeichen
            ->required()
            ->columnSpan(1),      // nimmt 1/7 Breite ein

        Forms\Components\TextInput::make('postal_code')
            ->label('Postleitzahl')
            ->maxLength(10)
            ->columnSpan(1),      // 2/7 Breite

        Forms\Components\TextInput::make('city')
            ->label('Ort')
            ->maxLength(80)
            ->columnSpan(5),      // 4/7 Breite
    ]),


                ])
                ->columnSpan(1),

            // RECHTE SPALTE: Kontakt & Bemerkungen
            Forms\Components\Group::make()
                ->schema([


                  // Row: jump_to_address + phone nebeneinander
        Forms\Components\Grid::make()
            ->columns([
                'default' => 1, // mobil untereinander
                'md' => 2,      // ab md nebeneinander
            ])
            ->schema([


                Forms\Components\TextInput::make('phone')
                    ->label('Telefon')
                    ->tel()
                    ->maxLength(20)
                    ->columnSpan(1),


                Forms\Components\TextInput::make('jump_to_address')
                    ->label('Folgende Adresse öffnen')
                    
                    ->placeholder('z. B. 123')
                    ->numeric()
                    ->dehydrated(false)
                    ->live(onBlur: true)
                    ->afterStateUpdated(function (?string $state) {
                        if (blank($state)) return;

                        $address = Address::find($state); // oder where('index', $state)

                        if (! $address) {
                            Notification::make()
                                ->title('Adresse nicht gefunden')
                                ->body("Es gibt keine Adresse mit ID {$state}.")
                                ->danger()
                                ->send();
                            return;
                        }

                        redirect(
                            AddressResource::getUrl('edit', ['record' => $address])
                        );
                    })
                    ->columnSpan(1),


            ]),


                    Forms\Components\TextInput::make('mail')
                        ->label('E-Mail')
                        ->email()
                        ->maxLength(80),

                    Forms\Components\TextInput::make('contact')
                        ->label('Kontaktperson')
                        ->maxLength(50),

                    Forms\Components\Textarea::make('remarks')
                        ->label('Bemerkungen')
                        ->rows(4)
                        ->maxLength(500),
                ])
                ->columnSpan(1),
        ]),
    ]),





                        Tabs\Tab::make('Einstellungen')
                    ->columns(columns: 4)
                    ->schema([ 

                        Fieldset::make('Adresse')
                            ->columns(4)
                            ->schema([

                                Forms\Components\Select::make('language_id')
                                    ->label('Sprache des Teilnehmers')
                                    ->default(1)
                                    ->relationship('language', 'textde'),

                                    
                                Forms\Components\Select::make('status_id')
                                    ->default(1)
                                    ->relationship('status', 'textde'),      
                                Forms\Components\Select::make('lab_type_id')
                                    ->label('Labortyp')
                                    ->default(2)
                                    ->relationship('labType', 'textde'),
                                Forms\Components\Select::make('lab_group_id')
                                    ->label('Laborgruppe')
                                    ->relationship('labGroup','textde', modifyQueryUsing: fn ($query) => $query->orderBy('id'))
                                    ->getOptionLabelFromRecordUsing(fn (Model $record) => "{$record->textde} ({$record->id}) ")
                                    ->default(1),

                                Forms\Components\Checkbox::make('qualab')
                                    ->default(false)
                                    ->inline(),

  
                            ]),
                        Fieldset::make('Probenversand/Protokoll')
                            ->columns(4)
                            ->schema([

                                Forms\Components\Select::make('ship_type_id')
                                    ->label('Protokollversand')
                                    ->required()
                                    ->default(1)
                                    ->relationship('shipType', 'textde'),

                                Forms\Components\Select::make('ship_format_id')
                                    ->label('Versandformat')
                                    ->default(1)
                                    ->relationship('shipFormat', 'textde'),


                                Forms\Components\Checkbox::make('difficult')
                                    ->label('Nicht extern erfassen')
                                    ->default(false)
                                    ->inline(),
                            ]),    

                        Fieldset::make('Auswertungen/Resultate')
                            ->columns(4)
                            ->schema([
                                Forms\Components\Select::make('report_type_id')
                                    ->label('Resultateversand-Gruppe')
                                    ->default(1)                              
                                    ->relationship('reportType', 'textde'),
                                Forms\Components\Select::make('report_format_id')
                                    ->label('Resultateversand-Typ')
                                    ->default(2)     
                                    ->relationship('reportFormat', 'textde'),   
                                Forms\Components\Checkbox::make('no_reminder')
                                    ->label('Keine Mahnung')
                                    ->default(false)   
                                    ->inline(),
                                Forms\Components\Checkbox::make('temp_no_reminder')
                                    ->label('Temporär keine Mahnung')
                                    ->default(false)   
                                    ->inLine(),    
                                Forms\Components\Checkbox::make('h3_education_only')
                                    ->label('H3 nur für Weiterbilung')
                                    ->default(false)  
                                    ->inline(),   
                                Forms\Components\Checkbox::make('report_multi_device')
                                    ->label('Mit Risikoabschätzung bei mehreren Geräten')
                                    ->default(false)  
                                    ->inline(),     
                                Forms\Components\TextInput::make('report_size_id')
                                    ->label('Layout für Auswertungen')
                                    ->default(1)  
                                    ->numeric(),      

                            ]),  
                                

                       




                    Forms\Components\TextInput::make('default_password')
                        ->columnspan(1)
                        ->maxLength(10)
                        ->default(fn () => 
                            strtolower(Str::random(2, 'abcdefghijkmnpqrstuvwxyz')) . random_int(1000, 9999)
                            ),
                    Forms\Components\TextInput::make('online_num')
                        ->numeric(),



                    Forms\Components\TextInput::make('qualab_num')
                        ->columnSpan(1)
                        ->maxLength(13),
                    Forms\Components\TextInput::make('sas_num')
                        ->columnSpan(1)
                        ->maxLength(20),      
                    ]),            
                Tabs\Tab::make('Rechnung')
                    ->columns(columns: 4)
                    ->schema([ 

                        Fieldset::make('Rechnungseinstellungen')
                            ->columns(4)
                            ->schema([
                                Forms\Components\Select::make('invoice_type_id')
                                    ->label('Rechnungstyp')
                                    ->default(1)
                                    ->relationship('invoiceType', 'textde'),
                                Forms\Components\TextInput::make('invoice_mail')
                                    ->label('E-Mail Adresse')
                                    ->columnSpan(3)
                                    ->maxLength(80), 
                                Forms\Components\Checkbox::make('no_charge')
                                    ->label('Gratis')
                                    ->default(false)
                                    ->inLine(),
                                Forms\Components\Checkbox::make('no_membership')
                                    ->label('Kein Mitgliederbeitrag')
                                    ->inline(),
                                Forms\Components\Checkbox::make('simple_membership')
                                    ->label('Mitgliederbeitrag nicht optimieren')
                                    ->inline(),

                            ]),   

                        Fieldset::make('Rechnungsadresse')
                            ->columns(4)
                            ->schema([

                                Forms\Components\TextInput::make('invoice_name')
                                    ->columnSpan(4)
                                    ->label('Name')
                                    ->maxLength(50),
                                Forms\Components\TextInput::make('invoice_address')
                                    ->label('Adresse')
                                    ->columnSpan(4)
                                    ->maxLength(80),
                                Forms\Components\TextInput::make('invoice_address2')
                                    ->label('Adresse 2')
                                    ->columnSpan(4)
                                    ->maxLength(80),
                Forms\Components\TextInput::make('invoice_address3')
                    ->label('Adresse 3')
                    ->columnSpan(4)
                    ->maxLength(80),
                Forms\Components\TextInput::make('invoice_street')
                    ->label('Strasse')
                    ->columnSpan(4)                
                    ->maxLength(80),
                Forms\Components\TextInput::make('invoice_country')
                    ->label('Land')
                    ->columnSpan(1)
                    ->maxLength(20),
                Forms\Components\TextInput::make('invoice_postal_code')
                    ->columnSpan(1)
                    ->maxLength(20),
                Forms\Components\TextInput::make('invoice_city')
                    ->columnSpan(2)
                    ->maxLength(80),
                            ]),

                    ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->searchable(isIndividual: true)
                    ->sortable(),
                Tables\Columns\TextColumn::make('salutation')
                    ->label('Anrede'),
                Tables\Columns\TextColumn::make('name')
                     ->label('Name')
                    ->searchable(isIndividual: true),
                Tables\Columns\TextColumn::make('address')
                    ->label('Adresse')
                    ->searchable(),
                Tables\Columns\TextColumn::make('address2')
                    ->label('Strasse')
                    ->searchable(),
                Tables\Columns\TextColumn::make('postal_code')
                    ->label('Postleitzahl')
                    ->searchable(isIndividual: true),
                Tables\Columns\TextColumn::make('city')
                    ->label('Stadt')
                    ->searchable(),
                Tables\Columns\TextColumn::make('country')
                    ->label('Land')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('phone')
                    ->label('Telefon')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('mail')
                    ->searchable()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('contact')
                    ->toggleable(isToggledHiddenByDefault: true),
                // Tables\Columns\TextColumn::make('remarks')
                //     ->label('Bemerkungen'),
                Tables\Columns\TextColumn::make('language.textde')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('labType.textde')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('labGroup.textde')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->toggleable(isToggledHiddenByDefault: true),


                Tables\Columns\TextColumn::make('full_address')
                    ->label('Copy Adresse')
                    ->state(function ($record) {
                        return trim(implode("\n", array_filter([
                            trim($record->salutation),
                            trim($record->name),
                            trim($record->address),
                            trim($record->address2),
                            trim($record->postal_code) . ' ' . trim($record->city),
                        ])));
                    })
                    ->copyable()
                    ->tooltip('Klicken um die ganze Adresse zu kopieren')
                    ->formatStateUsing(fn (string $state) => str($state)->limit(10, '…')),


                Tables\Columns\TextColumn::make('csv_clipboard')
                    ->label('Online Konto')
                    ->state(function ($record) {
                        return sprintf(
                            '"%s";"%s";"%s";"%s";"%s";"%s"',
                            $record->id,
                            trim($record->name),
                            trim($record->mail),
                            trim($record->name),
                            $record->language_id,
                            trim($record->default_password)
                        );
                    })
                    ->copyable()
                    ->formatStateUsing(fn (string $state) => str($state)->limit(10, '…'))
                    ->tooltip('klicken um die Angaben für online zu kopieren')




            ])

            ->paginated()
            ->paginationPageOptions([10, 25, 50])

            ->filters([
                 Filter::make('Status < 3')
                ->query(fn (Builder $query) => $query->where('status_id', '<', 3))
                ->default(), // ← das macht ihn zum Standardfilter
            ])

            ->headerActions([
                ExportAction::make()->exporter(AddressExporter::class)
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
            RelationManagers\SubscriptionsRelationManager::class,
            RelationManagers\SchedulesRelationManager::class,
            RelationManagers\ShippingsRelationManager::class,
            RelationManagers\ProtocolsRelationManager::class,
            RelationManagers\OneprotocolsRelationManager::class,
            RelationManagers\ResultsRelationManager::class,           
            RelationManagers\CertificateRelationManager::class,
            RelationManagers\JournalsRelationManager::class,
            RelationManagers\InvoicesRelationManager::class,
            RelationManagers\ZsrglnsRelationManager::class,
            RelationManagers\TimelinesRelationManager::class,
            RelationManagers\VersionsRelationManager::class,
            RelationManagers\StaffRelationManager::class,
            RelationManagers\SterilizersRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAddresses::route('/'),
            'create' => Pages\CreateAddress::route('/create'),
            'edit' => Pages\EditAddress::route('/{record}/edit'),
        ];
    }
}
