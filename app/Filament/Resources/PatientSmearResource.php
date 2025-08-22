<?php

namespace App\Filament\Resources;

use Filament\Forms;
use Filament\Tables;
use App\Models\Survey;
use Filament\Forms\Form;
use Filament\Tables\Table;
use App\Models\PatientSmear;
use Filament\Resources\Resource;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use App\Filament\Resources\PatientSmearResource\Pages;
use App\Filament\Resources\PatientSmearResource\RelationManagers;

class PatientSmearResource extends Resource
{
    protected static ?string $model = PatientSmear::class;

    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';
    protected static ?string $navigationGroup = 'Einstellungen Resultate';
    protected static ?string $navigationLabel = 'Blutbild Angaben Patient';

    protected static ?string $pluralModelLabel = 'Blutbild Angaben Patient';
    protected static ?string $modelLabel = 'Blutbild Angaben Patient';

    public static function form(Form $form): Form
    {
        return $form
            ->columns(6)
            ->schema([

                Forms\Components\Select::make('survey_id')
                        ->columnStart(1)
                        ->label('Ringversuch')
                        ->relationship(
                            name: 'survey',
                            titleAttribute: 'id',
                            modifyQueryUsing: fn ($query) => $query
                                ->where('status', 1)
                                ->orderByDesc('id') // höchste ID zuerst
                        )
                        ->getOptionLabelFromRecordUsing(function ($record) {
                            return "Q{$record->quarter} – {$record->year} ({$record->id})";
                        })
                        ->default(function () {
                            return \App\Models\Survey::where('status', 1)->orderByDesc('id')->value('id');
                        }),

                Forms\Components\Select::make('sample')
                    ->label('Probe')
                    ->options([
                        'A' => 'A',
                        'B' => 'B',
                    ])
                    ->required()
                    ->native(false),

                Forms\Components\TextInput::make('age')
                        ->columnStart(1)
                        ->numeric()
                    ->label('Alter')
                    ->maxLength(10),
                Forms\Components\Select::make('sex')
                    ->label('Geschlecht')
                    ->options([
                        'm' => 'm',
                        'f' => 'f',
                    ])
                    ->required()
                    ->native(false),
                Forms\Components\TextInput::make('hb')
                        ->columnStart(1)
                    ->label('Hb (g/L)')
                    ->maxLength(10),
                Forms\Components\TextInput::make('hc')
                    ->label('Hk (l/l)')
                    ->maxLength(10),
                Forms\Components\TextInput::make('ec')
                    ->label('Ec (T/l)')
                    ->maxLength(10),

                Forms\Components\TextInput::make('lc')
                    ->label('Lc (G/l)')
                    ->maxLength(10),

                Forms\Components\TextInput::make('tc')
                    ->label('Tc (G/l)')
                    ->maxLength(10),
               
                    ]);

    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort(function (Builder $query): Builder {
                    return $query
                        ->orderBy('survey_id', 'desc')
                        ->orderBy('sample', 'asc');
                })
            ->columns([

                    Tables\Columns\TextColumn::make('survey_id')
                    ->label('Ringversuch')
                    ->formatStateUsing(function ($state, $record) {
                        $survey = $record->survey;

                        if (!$survey) {
                            return "Unbekannt ($state)";
                        }

                        // Beispiel: quartal + jahr
                        return "{$survey->quarter}. Quartal {$survey->year} ({$survey->id})";
                    }),  

                Tables\Columns\TextColumn::make('sample')
                    ->label('Probe'),
                Tables\Columns\TextColumn::make('age')
                    ->label('Alter'),
                Tables\Columns\TextColumn::make('sex')
                    ->label('Geschlecht'),
                Tables\Columns\TextColumn::make('hb')
                    ->label('Hb'),
                    
                Tables\Columns\TextColumn::make('hc')
                    ->label('Hc'),
                Tables\Columns\TextColumn::make('lc')
                    ->label('Lc'),
                Tables\Columns\TextColumn::make('tc')
                    ->label('Tc'),
                Tables\Columns\TextColumn::make('ec')
                    ->label('Ec'),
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


                SelectFilter::make('survey_id')
                            ->label('Ringversuch')
                            // Optionen dynamisch laden
                            ->options(function () {
                                return Survey::query()
                                    ->where('status', 1)
                                    ->where('regular', 1)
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
                                    ->where('regular', 1)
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
            'index' => Pages\ListPatientSmears::route('/'),
            'create' => Pages\CreatePatientSmear::route('/create'),
            'edit' => Pages\EditPatientSmear::route('/{record}/edit'),
        ];
    }
}
