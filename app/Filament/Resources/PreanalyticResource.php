<?php

namespace App\Filament\Resources;

use Filament\Forms;
use Filament\Tables;
use App\Models\Survey;
use Filament\Forms\Form;
use Filament\Tables\Table;
use App\Models\Preanalytic;
use Filament\Resources\Resource;
use Illuminate\Support\Facades\DB;
use Filament\Tables\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use App\Filament\Resources\PreanalyticResource\Pages;
use App\Filament\Resources\PreanalyticResource\RelationManagers;

class PreanalyticResource extends Resource
{
    protected static ?string $model = Preanalytic::class;

    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';
    protected static ?string $navigationGroup = 'Einstellungen Resultate';
    protected static ?string $navigationLabel = 'Präanalytik Fragen';

    protected static ?string $pluralModelLabel = 'Präanalytik Fragen';
    protected static ?string $modelLabel = 'Präanalytik Fragen';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('evaluation')
                    ->numeric(),
                Forms\Components\TextInput::make('textde')
                    ->maxLength(100),
                Forms\Components\TextInput::make('menude')
                    ->maxLength(100),
                Forms\Components\TextInput::make('method_id')
                    ->numeric(),
                Forms\Components\TextInput::make('menu_num')
                    ->numeric(),
                Forms\Components\Select::make('translation_id')
                    ->relationship('translation', 'id'),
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
                ->orderBy('method_id','asc');
            })


            ->columns([
                Tables\Columns\TextColumn::make('survey.quarter'),
                Tables\Columns\TextColumn::make('survey.year'),
                Tables\Columns\TextColumn::make('method.substancede'),
                Tables\Columns\TextColumn::make('method.instrumentde'),


                Tables\Columns\TextColumn::make('evaluation')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('textde')
                    ->searchable(),
                Tables\Columns\TextColumn::make('menude')
                    ->searchable(),
                Tables\Columns\TextColumn::make('method_id')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('menu_num')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('translation.id')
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



            ->headerActions([
                

                Action::make('Vorlage erstellen')
                    ->label('10 Einträge als Vorlage für neuen Ringversuch')
                    ->icon('heroicon-o-document-arrow-down')
                    ->color('success')
                    ->form([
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
                    ])

->action(function (array $data) {
    $surveyId = (int) $data['survey_id'];
    $now = now();

    // Optional: Duplikate vermeiden
    if (Preanalytic::where('survey_id', $surveyId)->exists()) {
        Notification::make()
            ->title('Für diese Survey-ID existieren bereits Einträge.')
            ->danger()
            ->send();
        return;
    }

    $rows = [];

    // 1–9: method_id 1838..1846, evaluation=2, translation_id=516
    for ($method = 1838; $method <= 1846; $method++) {
        $rows[] = [
            'evaluation'     => 2,
            'method_id'      => $method,
            'menu_num'       => 515,
            'translation_id' => 516,
            'survey_id'      => $surveyId,
            'created_at'     => $now,
            'updated_at'     => $now,
            'textde' => 'Welche Aussage ist korrekt',
             'menude' => 'A,B,C,D',
        ];
    }

    // 10: method_id 2265, evaluation=1, translation_id=528
    $rows[] = [
        'evaluation'     => 1,
        'method_id'      => 2265,
        'menu_num'       => 515,
        'translation_id' => 528,
        'survey_id'      => $surveyId,
        'created_at'     => $now,
        'updated_at'     => $now,
        'textde' => 'Skala 1 bis 10',
        'menude' => 'Evaluation',
    ];

    DB::transaction(fn () => Preanalytic::insert($rows));

    Notification::make()
        ->title('10 Einträge angelegt')
        ->body("Defaults für Survey-ID {$surveyId} wurden erstellt.")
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
            'index' => Pages\ListPreanalytics::route('/'),
            'create' => Pages\CreatePreanalytic::route('/create'),
            'edit' => Pages\EditPreanalytic::route('/{record}/edit'),
        ];
    }
}
