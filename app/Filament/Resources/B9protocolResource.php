<?php

namespace App\Filament\Resources;

use Filament\Forms;
use Filament\Tables;
use App\Models\Survey;
use Filament\Forms\Form;
use App\Models\B9protocol;
use Filament\Tables\Table;

use Filament\Resources\Resource;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use App\Filament\Resources\B9protocolResource\Pages;
use App\Filament\Resources\B9protocolResource\RelationManagers;



class B9protocolResource extends Resource
{
    protected static ?string $model = B9protocol::class;

    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';
    protected static ?string $navigationGroup = 'Einstellungen Resultate';
    protected static ?string $navigationLabel = 'B9 Protokolle';

    protected static ?string $pluralModelLabel = 'B9 Protokolle';
    protected static ?string $modelLabel = 'B9 Protokolle';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('sample')
                    ->numeric(),
                Forms\Components\TextInput::make('suscept')
                    ->numeric(),
                Forms\Components\TextInput::make('material')
                    ->maxLength(85),
                Forms\Components\TextInput::make('diagnosis')
                    ->maxLength(85),
                Forms\Components\TextInput::make('language_id')
                    ->numeric(),
                Forms\Components\TextInput::make('question')
                    ->maxLength(85),
                Forms\Components\TextInput::make('blab')
                    ->numeric(),
                Forms\Components\Select::make('survey_id')
                    ->relationship('survey', 'id'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table

        ->defaultSort(function (Builder $query): Builder {
            return $query
            ->orderBy('survey_id','desc')
            ->orderBy('sample','asc')
            ->orderBy('language_id','asc');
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
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('suscept')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('material')
                    ->searchable(),
                Tables\Columns\TextColumn::make('diagnosis')
                    ->searchable(),
                Tables\Columns\TextColumn::make('language_id')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('question')
                    ->searchable(),
                Tables\Columns\TextColumn::make('blab')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('survey.id')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            
            ->headerActions([
            Tables\Actions\Action::make('generate15')
                ->label('15 Protokolle erstellen')
                ->modalHeading('15 Protokolle generieren')
                ->requiresConfirmation()
                ->form([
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

                    TextInput::make('resist_a')
                        ->label('Resistenzen Probe A')
                        ->numeric()
                        ->default(6)
                        ->required(),

                    TextInput::make('resist_b')
                        ->label('Resistenzen Probe B')
                        ->numeric()
                        ->default(6)
                        ->required(),
                ])
                ->action(function (array $data) {
                    $surveyId = $data['survey_id'];
                    $resistA = $data['resist_a'];
                    $resistB = $data['resist_b'];

                    $questions = [
                        1 => 'Potentiell pathogene Bakterien (Genus + Spezies)',
                        2 => 'Germes potientiellement pathogènes (Genre + espèce)',
                        3 => 'Germi potenzialmente patogeni (Genere + specie)',
                    ];

                    $suffixes = [
                        1 => ' + Resistenzprüfung',
                        2 => ' + antibiogramme',
                        3 => ' + esame delle resistenze',
                    ];

                    foreach (range(1, 5) as $sample) {
                        foreach ([1, 2, 3] as $languageId) {
                            $question = $questions[$languageId];
                            if (in_array($sample, [1, 2])) {
                                $question .= $suffixes[$languageId];
                            }

                            $suscept = match ($sample) {
                                1 => $resistA,
                                2 => $resistB,
                                default => null,
                            };



                            \App\Models\B9protocol::create([
                                'survey_id'     => $surveyId,
                                'sample'        => $sample,
                                'language_id'   => $languageId,
                                'suscept'       => $suscept,
                                'question'      => $question,
                            ]);
                        }
                    }

                    \Filament\Notifications\Notification::make()
                        ->title('15 Protokolle erstellt')
                        ->success()
                        ->send();
                }),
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
            'index' => Pages\ListB9protocols::route('/'),
            'create' => Pages\CreateB9protocol::route('/create'),
            'edit' => Pages\EditB9protocol::route('/{record}/edit'),
        ];
    }
}
