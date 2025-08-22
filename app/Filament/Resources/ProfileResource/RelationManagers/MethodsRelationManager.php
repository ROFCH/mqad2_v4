<?php

namespace App\Filament\Resources\ProfileResource\RelationManagers;

use Filament\Forms;
use App\Models\Unit;
use Filament\Tables;
use App\Models\Method;
use Filament\Forms\Get;
use Filament\Forms\Form;
use Filament\Tables\Table;
use Filament\Forms\Components\Select;
use Illuminate\Database\Eloquent\Model;


use Filament\Tables\Actions\AttachAction;
use Illuminate\Database\Eloquent\Builder;
use Filament\Forms\Components\Placeholder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Filament\Resources\RelationManagers\RelationManager;


class MethodsRelationManager extends RelationManager
{
    protected static string $relationship = 'methods';

    public function form(Form $form): Form
    {
        return $form
            ->schema([

                Placeholder::make('product_code')->label('Produktcode'),
                Placeholder::make('substance_textde')->label('Substanz (DE)'),
                Placeholder::make('instrument_textde')->label('Instrument (DE)'),

                // Select::make('unit_id')
                //     ->label('Einheit')
                //     ->required()
                //     ->searchable()
                //     ->options(function () use ($record) {
                //         return \App\Models\Unit::query()
                //             ->where('units.substance_id', $record->substance_id) // nach Substanz der Methode filtern
                //             ->leftJoin('unit_symbols', 'unit_symbols.id', '=', 'units.unit_symbol_id')
                //             ->orderBy('units.sort')
                //             ->get(['units.id', 'units.conversion', 'unit_symbols.textde'])
                //             ->mapWithKeys(fn ($u) => [
                //                 $u->id => trim(($u->textde ?? '') . (isset($u->conversion) ? " ({$u->conversion})" : '')),
                //             ])
                //             ->all();
                //     }),

                // Editierbar: Sample
                Select::make('sample_id')
                    ->label('ProbeNr')
                    ->required()
                    ->options(collect(range(0, 10))->mapWithKeys(fn ($i) => [$i => (string) $i])->all())
                    ->native(false),

            ]);
    }

    public function table(Table $table): Table
    {
        return $table
        ->recordAction('editPivot')
        ->modifyQueryUsing(function (Builder $query) {
            $query
                ->leftJoin('substances', 'substances.id', '=', 'methods.substance_id')
                ->leftJoin('products', 'products.id', '=', 'substances.product_id')
                // kein select() hier!
                ->orderBy('products.code')
                ->orderBy('method_profile.sample_id') // Pivot-Feld
                ->orderBy('substances.textde');
        })
            ->recordTitleAttribute('Id')



            ->columns([
                //Tables\Columns\TextColumn::make('id'),

                Tables\Columns\TextColumn::make('substance.product.code')
                    ->label("Probe"),
                Tables\Columns\TextColumn::make('pivot.sample_id')
                    ->label("ProbeNr"),
                Tables\Columns\TextColumn::make('substance.textde')
                    ->label('substanz'),
                Tables\Columns\TextColumn::make('instrument.textde')
                    ->label('Gerät'),
                Tables\Columns\TextColumn::make('pivot.unit.unitSymbol.textde')
                    ->label('Einheit'),

            ])
            ->filters([
                //
            ])
            ->headerActions([




                Tables\Actions\AttachAction::make()
                    ->label('Methode anhängen')
                    ->modalHeading('Neue Methode anhängen')
                    ->modalDescription('Bitte wählen Sie Methode, Einheit und Sample aus.')
                    ->form([
                        // 1) METHODEN-SELECT (Name MUSS 'recordId' sein)
                        Select::make('recordId')
                            ->label('Methode')
                            ->required()
                            ->searchable()
                            ->preload()
                            ->reactive()
                            ->options(function () {
                                return Method::query()
                                    ->leftJoin('substances', 'substances.id', '=', 'methods.substance_id')
                                    ->leftJoin('products', 'products.id', '=', 'substances.product_id')
                                    ->leftJoin('instruments', 'instruments.id', '=', 'methods.instrument_id')
                                    ->orderBy('products.code')
                                    ->orderBy('substances.textde')
                                    ->orderBy('instruments.textde')
                                    ->limit(50)
                                    ->get([
                                        'methods.id',
                                        'products.code as p_code',
                                        'substances.textde as s_textde',
                                        'instruments.textde as i_textde',
                                    ])
                                    ->mapWithKeys(fn($row) => [
                                        $row->id => collect([$row->p_code, $row->s_textde, $row->i_textde])
                                            ->filter()
                                            ->join(' - '),
                                    ])
                                    ->all();
                            })
                            ->getSearchResultsUsing(function (string $search): array {
                                $like = '%' . $search . '%';

                                return Method::query()
                                    ->leftJoin('substances', 'substances.id', '=', 'methods.substance_id')
                                    ->leftJoin('products', 'products.id', '=', 'substances.product_id')
                                    ->leftJoin('instruments', 'instruments.id', '=', 'methods.instrument_id')
                                    ->when($search !== '', fn($q) => $q->where(function ($q) use ($like) {
                                        $q->where('products.code', 'like', $like)
                                            ->orWhere('substances.textde', 'like', $like)
                                            ->orWhere('instruments.textde', 'like', $like);
                                    }))
                                    ->orderBy('products.code')
                                    ->orderBy('substances.textde')
                                    ->orderBy('instruments.textde')
                                    ->limit(50)
                                    ->get([
                                        'methods.id',
                                        'products.code as p_code',
                                        'substances.textde as s_textde',
                                        'instruments.textde as i_textde',
                                    ])
                                    ->mapWithKeys(fn($row) => [
                                        $row->id => collect([$row->p_code, $row->s_textde, $row->i_textde])
                                            ->filter()
                                            ->join(' - '),
                                    ])
                                    ->all();
                            })
                            ->getOptionLabelUsing(function ($value): ?string {
                                if (!$value) return null;

                                $m = Method::query()
                                    ->leftJoin('substances', 'substances.id', '=', 'methods.substance_id')
                                    ->leftJoin('products', 'products.id', '=', 'substances.product_id')
                                    ->leftJoin('instruments', 'instruments.id', '=', 'methods.instrument_id')
                                    ->where('methods.id', $value)
                                    ->first([
                                        'methods.id',
                                        'products.code as p_code',
                                        'substances.textde as s_textde',
                                        'instruments.textde as i_textde',
                                    ]);

                                return $m
                                    ? collect([$m->p_code, $m->s_textde, $m->i_textde])->filter()->join(' - ')
                                    : null;
                            })
                            ->afterStateUpdated(function (callable $set, $state) {
                                if (!$state) {
                                    $set('unit_id', null);
                                    return;
                                }
                                $substanceId = Method::whereKey($state)->value('substance_id');

                                $defaultUnitId = Unit::query()
                                    ->where('substance_id', $substanceId)
                                    ->where('sort', 1)
                                    ->value('id');

                                $set('unit_id', $defaultUnitId);
                            }),

                        // 2) EINHEIT (abhängig von Methode), Anzeige: unit_symbols.textde (conversion)
                        Forms\Components\Select::make('unit_id')
                            ->label('Einheit')
                            ->required()
                            ->searchable()
                            ->reactive()
                            ->disabled(fn(Get $get) => blank($get('recordId')))
                            ->options(function (Get $get) {
                                $methodId = $get('recordId');
                                if (!$methodId) return [];

                                $substanceId = Method::whereKey($methodId)->value('substance_id');
                                if (!$substanceId) return [];

                                return Unit::query()
                                    ->where('units.substance_id', $substanceId)
                                    ->leftJoin('unit_symbols', 'unit_symbols.id', '=', 'units.unit_symbol_id')
                                    ->orderBy('units.sort')
                                    ->get(['units.id', 'units.conversion', 'unit_symbols.textde'])
                                    ->mapWithKeys(fn($u) => [
                                        $u->id => trim(($u->textde ?? '') . (isset($u->conversion) ? " ({$u->conversion})" : '')),
                                    ])
                                    ->all();
                            })
                            ->afterStateHydrated(function (callable $set, Get $get, $state) {
                                if (filled($state)) return;

                                $methodId = $get('recordId');
                                if (!$methodId) return;

                                $substanceId = Method::whereKey($methodId)->value('substance_id');
                                if (!$substanceId) return;

                                $defaultUnitId = Unit::query()
                                    ->where('substance_id', $substanceId)
                                    ->where('sort', 1)
                                    ->value('id');

                                if ($defaultUnitId) {
                                    $set('unit_id', $defaultUnitId);
                                }
                            }),

                        //Forms\Components\TextInput::make('sample_id'),

                        // 3) SAMPLE 0–10 (Default 0)
                        Forms\Components\Select::make('sample_id')
                            ->label('Probe Nr.')
                            ->required()
                            ->default(0)
                            ->options(collect(range(0, 10))->mapWithKeys(fn($i) => [$i => (string) $i])->all())
                            ->native(false),
                    ])



        ])
            ->actions([
                
                Tables\Actions\DetachAction::make(),
                //Tables\Actions\DeleteAction::make(),

               
    \Filament\Tables\Actions\EditAction::make('editPivot')
        ->label('Bearbeiten')
        ->icon('heroicon-m-pencil-square')
        ->modalHeading('Verknüpfung bearbeiten')
        // Formular im Modal: Infos read-only, Pivot-Felder editierbar
        ->form(fn (\Illuminate\Database\Eloquent\Model $record): array => [
            \Filament\Forms\Components\Placeholder::make('product_code')
                ->label('Produktcode')
                ->content($record->substance?->product?->code),
            \Filament\Forms\Components\Placeholder::make('substance_textde')
                ->label('Substanz (DE)')
                ->content($record->substance?->textde),
            \Filament\Forms\Components\Placeholder::make('instrument_textde')
                ->label('Instrument (DE)')
                ->content($record->instrument?->textde),

            \Filament\Forms\Components\Select::make('unit_id')
                ->label('Einheit')
                ->required()
                ->searchable()
                ->options(function () use ($record) {
                    // Units nach Substanz der Methode filtern, Label: unit_symbols.textde (conversion)
                    return \App\Models\Unit::query()
                        ->where('units.substance_id', $record->substance_id)
                        ->leftJoin('unit_symbols', 'unit_symbols.id', '=', 'units.unit_symbol_id')
                        ->orderBy('units.sort')
                        ->get(['units.id', 'units.conversion', 'unit_symbols.textde'])
                        ->mapWithKeys(fn ($u) => [
                            $u->id => trim(($u->textde ?? '') . (isset($u->conversion) ? " ({$u->conversion})" : '')),
                        ])
                        ->all();
                }),

            \Filament\Forms\Components\Select::make('sample_id')
                ->label('ProbeNr')
                ->required()
                ->default(0)
                ->options(collect(range(0, 10))->mapWithKeys(fn ($i) => [$i => (string) $i])->all())
                ->native(false),
        ])
        // Felder beim Öffnen mit aktuellen Pivot-Werten befüllen
        ->fillForm(function (\Illuminate\Database\Eloquent\Model $record): array {
            $record->loadMissing(['substance.product', 'instrument']); // falls Lazy Loading verhindert ist
            return [
                'unit_id'   => $record->pivot?->unit_id,
                'sample_id' => $record->pivot?->sample_id,
            ];
        })
        // Beim Speichern NUR die Pivot-Zeile aktualisieren
        ->action(function (\Illuminate\Database\Eloquent\Model $record, array $data, $livewire) {
            $profileId = $livewire->ownerRecord->getKey(); // aktuelles Profil im RelationManager
            $record->profiles()->updateExistingPivot($profileId, [
                'unit_id'   => $data['unit_id'],
                'sample_id' => $data['sample_id'],
            ]);
        })
        ->successNotificationTitle('Verknüpfung aktualisiert'),
])
            ->bulkActions([


        Tables\Actions\DetachBulkAction::make()
            ->label('Aus Profil entfernen')
            ->modalHeading('Ausgewählte Methoden aus Profil entfernen')
            
            ->requiresConfirmation()
            ->deselectRecordsAfterCompletion()
            ->successNotificationTitle('Verknüpfungen entfernt'),



            ]);
    }
}
