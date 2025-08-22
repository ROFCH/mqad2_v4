<?php

namespace App\Filament\Resources;

use Filament\Forms;
use Filament\Tables;
use Filament\Forms\Form;
use App\Models\Sterilizer;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use App\Models\Subscription;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Resources\Resource;
use Filament\Tables\Actions\Action;
use Illuminate\Support\Facades\View;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Checkbox;
use Illuminate\Database\Eloquent\Model;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Builder;
use App\Filament\Exports\SterilizerExporter;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use App\Filament\Resources\SterilizerResource\Pages;
use App\Filament\Resources\SterilizerResource\RelationManagers;

class SterilizerResource extends Resource
{
    protected static ?string $model = Sterilizer::class;

    protected static ?string $navigationIcon = 'heroicon-o-circle-stack';
    protected static ?string $navigationGroup = 'Daten zur Adresse';
    protected static ?string $navigationLabel = 'Sterilisatorkontrolle';

    protected static ?string $pluralModelLabel = 'Sterilisatorkontrollen';
    protected static ?string $modelLabel = 'Sterilisatorkontrolle';

    public static function form(Form $form): Form
    {
        return $form
            ->columns(5)
            ->schema([
                Forms\Components\Placeholder::make('address_info')
                    ->hiddenlabel()
                    ->content(function ($record) {
                        return "{$record->address_id} {$record->address->name} {$record->address->city}";
                    })
                    ->extraAttributes([
                        'class' => 'font-bold text-xl',
                    ])
                    ->columnSpan(3),
                Forms\Components\TextInput::make('ship_lot')
                    ->label('Versand Lot')
                    ->columnStart(1)
                    ->numeric(),
                Forms\Components\DatePicker::make('shipping')
                    ->date("d.m.Y")
                    ->label('Versanddatum'),
                Forms\Components\DatePicker::make('testing')
                    ->columnStart(1)
                    ->date("d.m.Y")
                    ->label('Testdatum'),
                Forms\Components\TextInput::make('inc_lot')
                    ->columnStart(1)
                    ->label('Inkubations Lot')
                    ->numeric(),
                Forms\Components\DatePicker::make('incubation')
                    ->date("d.m.Y")
                    ->label('Inkubationsdatum')
                    ,
                Forms\Components\TextInput::make('strip1')
                    ->columnStart(1)
                    ->numeric(),
                Forms\Components\TextInput::make('strip2')
                    ->numeric(),
                Forms\Components\TextInput::make('strip3')
                    ->numeric(),
                Forms\Components\TextInput::make('strip4')
                    ->numeric(),
                Forms\Components\TextInput::make('striptk')
                    ->label('Kontrollstreifen')
                    ->numeric(),

                Forms\Components\TextInput::make('sterilizer')
                    ->label('Sterilisator')
                    ->columnStart(1)
                    ->columnSpan(2)
                    ->helperText('Bei mehreren Geräten zuerst den Typ, dann Nr. xxx eingeben'),

                Forms\Components\TextInput::make('conditions')
                    ->label('Bedingungen')
                    ->columnSpan(2),
                Forms\Components\TextInput::make('year')
                    ->label('Jahr')
                    ->default(date('Y'))
                    ->columnStart(1)
                    ->numeric(),

            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('address_id')
                    ->label('Tnr')
                    ->alignCenter(),
                Tables\Columns\TextColumn::make('address.name')
                    ->label('Teilnehmer')
                    ->searchable(),
                Tables\Columns\TextColumn::make('ship_lot')
                    ->label('Versand Lot')
                    ->alignCenter(),
                Tables\Columns\TextColumn::make('shipping')
                    ->label('Versand Datum')
                    ->date("d.m.Y")
                    ->alignCenter(),
                Tables\Columns\TextColumn::make('testing')
                    ->label('Test Datum')
                    ->date("d.m.Y")
                    ->alignCenter(),
                Tables\Columns\TextColumn::make('inc_lot')
                    ->label('Ink Lot')
                    ->alignCenter(),
                Tables\Columns\TextColumn::make('incubation')
                    ->label('Inkubation Datum')
                    ->date("d.m.Y")
                    ->alignCenter(),
                Tables\Columns\TextColumn::make('strip1')
                    ->label('St 1')
                    ->alignCenter(),
                Tables\Columns\TextColumn::make('strip2')
                    ->label('St 2')
                    ->alignCenter(),
                Tables\Columns\TextColumn::make('strip3')
                    ->label('St 3')
                    ->alignCenter(),
                Tables\Columns\TextColumn::make('strip4')
                    ->label('St 4')
                    ->alignCenter(),
                Tables\Columns\TextColumn::make('striptk')
                    ->label('KT')
                    ->alignCenter(),

                Tables\Columns\TextColumn::make('sterilizer')
                    ->label('Sterilisator')
                    ->searchable(),
                Tables\Columns\TextColumn::make('conditions')
                    ->label('Bedingungen')
                    ->searchable(),
                Tables\Columns\TextColumn::make('year')
                    ->label('Jahr')
                    ->alignCenter(),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('year')
                    ->label('Jahr')
                    ->options([
                        date('Y') => date('Y'),
                        date('Y') - 1 => 'Letztes Jahr',
                        date('Y') - 2 => 'Vorletztes Jahr',
                    ])
                    ->default(date('Y')),
            ])


            ->headerActions([

                Tables\Actions\ExportAction::make()
                    ->exporter(SterilizerExporter::class),

                // Neue Einträge aus der Bestllung
                Action::make('Erstelle neue Sterilisator-Einträge')
                    ->label('Neu aus Bestellungen')
                    ->icon('heroicon-o-plus')
                    ->color('success')
                    ->requiresConfirmation()
                    ->action(function () {
                        $year = now()->year;

                        // Adressen mit gültigem Produkt 32 Abo für dieses Jahr
                        $subscriptions = Subscription::where('product_id', 32)
                            ->where('start_year', '<=', $year)
                            ->where(function ($q) use ($year) {
                                $q->where('stop_year', 0)
                                    ->orWhere('stop_year', '>=', $year);
                            })
                            ->pluck('address_id')
                            ->unique();

                        $created = 0;

                        foreach ($subscriptions as $addressId) {
                            // Prüfen, ob schon existiert
                            $exists = Sterilizer::where('address_id', $addressId)
                                ->where('year', $year)
                                ->exists();

                            if (!$exists) {
                                Sterilizer::create([
                                    'address_id' => $addressId,
                                    'year' => $year,
                                ]);
                                $created++;
                            }
                        }

                        Notification::make()
                            ->title('Fertig')
                            ->body("{$created} neue Sterilisator-Einträge für {$year} wurden erstellt.")
                            ->success()
                            ->send();
                    }),

                // Ende neue Einträge aus der Bestellung

                Action::make('neuerVersand')
                    ->label('Neuer Versand')
                    ->icon('heroicon-o-truck')
                    ->color('primary')
                    ->requiresConfirmation()
                    ->form([
                        TextInput::make('anzahl')
                            ->label('Anzahl Adressen für neue Versandcharge')
                            ->numeric()
                            ->required()
                            ->minValue(1),
                    ])
                    ->action(function (array $data, $livewire) {
                        $currentYear = now()->year;
                        $filterYear = $livewire->tableFilters['year']['value'] ?? null;

                        // Prüfen, ob Filter aktiv und auf aktuelles Jahr gesetzt
                        if ($filterYear != $currentYear) {
                            Notification::make()
                                ->title('Fehler')
                                ->body('Die Aktion ist nur im aktuellen Jahr möglich.')
                                ->danger()
                                ->send();
                            return;
                        }

                        // Höchste vorhandene Versandcharge (ship_lot)
                        $maxLot = Sterilizer::where('year', $currentYear)
                            ->whereNotNull('ship_lot')
                            ->max('ship_lot');

                        $newLot = $maxLot ? $maxLot + 1 : 1;

                        // Sterilizer ohne Versandcharge, im aktuellen Jahr
                        $targets = Sterilizer::where('year', $currentYear)
                            ->whereNull('ship_lot')
                            ->orderBy('id') // oder nach address_id oder wie du willst
                            ->limit($data['anzahl'])
                            ->get();

                        $updated = 0;

                        foreach ($targets as $sterilizer) {
                            $sterilizer->update(['ship_lot' => $newLot]);
                            $updated++;
                        }

                        Notification::make()
                            ->title('Versand erstellt')
                            ->body("{$updated} Adressen wurden der neuen Versandcharge #{$newLot} zugewiesen.")
                            ->success()
                            ->send();
                    }),



                Action::make('versandetiketten')
                    ->label('Versandetiketten')
                    ->icon('heroicon-o-printer')
                    ->modalButton('PDF erstellen')
                    ->modalHeading('Versandetiketten drucken')
                    ->form([

                        Select::make('ship_lot')
                            ->label('Versandcharge')
                            ->options(function () {
                                $year = now()->year;

                                return Sterilizer::whereNotNull('ship_lot')
                                    ->where('year', $year)
                                    ->orderByDesc('ship_lot')
                                    ->pluck('ship_lot', 'ship_lot')
                                    ->toArray();
                            })
                            ->default(function () {
                                $year = now()->year;

                                return Sterilizer::whereNotNull('ship_lot')
                                    ->where('year', $year)
                                    ->max('ship_lot');
                            })
                            ->required(),


                        Checkbox::make('set_shipping_date')
                            ->label('Versanddatum (aktuelles Datum) einfügen'),
                    ])

                    ->action(function (array $data) {
                        $shipLot = $data['ship_lot'];
                        $year = now()->year;
                        $addShippingDate = $data['set_shipping_date'] ?? false;

                        $sterilizers = Sterilizer::with('address')
                            ->where('ship_lot', $shipLot)
                            ->where('year', $year)
                            ->orderBy('address_id')
                            ->get();

                        if ($sterilizers->isEmpty()) {
                            Notification::make()
                                ->title('Keine Einträge gefunden')
                                ->body("Für Versandcharge #{$shipLot} wurden keine Daten gefunden.")
                                ->warning()
                                ->send();
                            return;
                        }


                        if ($addShippingDate) {
                            foreach ($sterilizers as $s) {
                                if (is_null($s->shipping)) {
                                    $s->shipping = now();
                                    $s->save();
                                }
                            }
                        }

                        // PDF direkt erstellen
                        $pdf = Pdf::loadView('pdf.etiketten', [
                            'sterilizers' => $sterilizers,
                            'shipLot' => $shipLot,
                        ])->setPaper('a4');

                        return response()->streamDownload(
                            fn() => print($pdf->output()),
                            "etiketten_versand_{$shipLot}.pdf"
                        );
                    }),

                Action::make('inkubation')
                    ->modalSubmitActionLabel('PDF erstellen')
                    ->label('Inkubation')
                    ->icon('heroicon-o-clipboard-document')
                    ->form([
                        Select::make('inc_lot')
                            ->label('Inkubationscharge')
                            ->options(function () {
                                $year = now()->year;

                                return \App\Models\Sterilizer::whereNotNull('inc_lot')
                                    ->where('year', $year)
                                    ->orderBy('inc_lot')
                                    ->pluck('inc_lot', 'inc_lot')
                                    ->toArray();
                            })
                            ->default(function () {
                                $year = now()->year;

                                return \App\Models\Sterilizer::whereNotNull('inc_lot')
                                    ->where('year', $year)
                                    ->max('inc_lot');
                            })

                            ->required(),

                        Checkbox::make('set_incubation_date')
                            ->label('Inkubationsdatum = aktuelles Datum setzen')
                        /* inc_lot Select siehe oben */
                    ])
                    ->action(function (array $data) {
                        $year = now()->year;
                        $incLot = $data['inc_lot'];

                        $sterilizers = \App\Models\Sterilizer::with('address')
                            ->where('inc_lot', $incLot)
                            ->where('year', $year)
                            ->orderBy('address_id')
                            ->get();

                        if ($sterilizers->isEmpty()) {
                            \Filament\Notifications\Notification::make()
                                ->title('Keine Daten gefunden')
                                ->body("Keine Einträge für Inkubations-Lot {$incLot} im Jahr {$year}.")
                                ->warning()
                                ->send();
                            return;
                        }

                        $setIncubationDate = $data['set_incubation_date'] ?? false;

                        if ($setIncubationDate) {
                            foreach ($sterilizers as $s) {
                                if (is_null($s->incubation)) {
                                    $s->incubation = now();
                                    $s->save();
                                }
                            }
                        }

                        foreach ($sterilizers as $s) {
                            if (str_contains($s->sterilizer, 'Nr.')) {
                                $s->geraet = trim(Str::after($s->sterilizer, 'Nr.'));
                            } else {
                                $s->geraet = null;
                            }
                        }


                        $pdf = Pdf::loadView('pdf.inkubation-protokoll', [
                            'sterilizers' => $sterilizers,
                            'incLot' => $incLot,
                            'date' => now()->format('d.m.Y'),
                        ])->setPaper('a4');

                        return response()->streamDownload(
                            fn() => print($pdf->output()),
                            "inkubation_protokoll_lot_{$incLot}.pdf"
                        );
                    }),


                Action::make('inkubationsEtiketten')
                    ->label('Etiketten (Inkubation)')
                    ->icon('heroicon-o-tag')
                    ->modalSubmitActionLabel('PDF erstellen')
                    ->modalHeading('Inkubationsetiketten drucken')
                    ->form([
                        Select::make('inc_lot')
                            ->label('Inkubationscharge')
                            ->options(function () {
                                $year = now()->year;

                                return \App\Models\Sterilizer::whereNotNull('inc_lot')
                                    ->where('year', $year)
                                    ->orderBy('inc_lot')
                                    ->pluck('inc_lot', 'inc_lot')
                                    ->toArray();
                            })
                            ->default(fn() => \App\Models\Sterilizer::where('year', now()->year)->max('inc_lot'))
                            ->required(),
                    ])
                    ->action(function (array $data) {
                        $incLot = $data['inc_lot'];
                        $year = now()->year;

                        $sterilizers = \App\Models\Sterilizer::with('address')
                            ->where('inc_lot', $incLot)
                            ->where('year', $year)
                            ->orderBy('address_id')
                            ->get();

                        if ($sterilizers->isEmpty()) {
                            Notification::make()
                                ->title('Keine Einträge gefunden')
                                ->body("Keine Einträge für Inkubationscharge {$incLot} im Jahr {$year}.")
                                ->warning()
                                ->send();
                            return;
                        }

                        $pdf = Pdf::loadView('pdf.inkubation-etiketten', [
                            'sterilizers' => $sterilizers,
                        ])->setPaper('a4', 'portrait');

                        return response()->streamDownload(
                            fn() => print($pdf->output()),
                            "etiketten_inkubation_lot_{$incLot}.pdf"
                        );
                    }),



                Action::make('eintragen_resultate')
                    ->label('Resultate eintragen')
                    ->icon('heroicon-o-check-circle')
                    ->form([
                        Select::make('inc_lot')
                            ->label('Inkubationscharge')
                            ->options(function () {
                                $year = now()->year;
                                return \App\Models\Sterilizer::whereNotNull('inc_lot')
                                    ->where('year', $year)
                                    ->orderBy('inc_lot')
                                    ->pluck('inc_lot', 'inc_lot')
                                    ->toArray();
                            })
                            ->default(fn() => \App\Models\Sterilizer::where('year', now()->year)->max('inc_lot'))
                            ->required(),
                    ])

                    ->requiresConfirmation()
                    ->color('success')
                    ->action(function (array $data) {
                        $year = now()->year;
                        $incLot = $data['inc_lot'];

                        $sterilizers = \App\Models\Sterilizer::where('inc_lot', $incLot)
                            ->where('year', $year)
                            ->get();

                        if ($sterilizers->isEmpty()) {
                            Notification::make()
                                ->title('Keine Daten gefunden')
                                ->body("Keine Sterilizer mit Inkubationscharge {$incLot} im Jahr {$year} gefunden.")
                                ->danger()
                                ->send();
                            return;
                        }

                        foreach ($sterilizers as $s) {
                            $s->update([
                                'strip1' => 1,
                                'strip2' => 1,
                                'strip3' => 1,
                                'strip4' => 1,
                                'striptk' => 2,
                            ]);
                        }

                        Notification::make()
                            ->title('Resultate eingetragen')
                            ->body(count($sterilizers) . ' Datensätze wurden aktualisiert.')
                            ->success()
                            ->send();
                    })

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
            'index' => Pages\ListSterilizers::route('/'),
            'create' => Pages\CreateSterilizer::route('/create'),
            'edit' => Pages\EditSterilizer::route('/{record}/edit'),
        ];
    }
}
