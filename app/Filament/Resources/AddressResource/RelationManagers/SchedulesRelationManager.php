<?php

namespace App\Filament\Resources\AddressResource\RelationManagers;

use Filament\Forms;
use Filament\Tables;
use App\Models\Survey;
use Filament\Forms\Form;
use Filament\Tables\Table;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Eloquent\Model;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Filament\Resources\RelationManagers\RelationManager;

class SchedulesRelationManager extends RelationManager
{
    protected static string $relationship = 'Schedules';
    protected static ?string $title = 'Ersatz- und Spezialtermine';

    public function form(Form $form): Form
    {

        $currentSurvey = Survey::where('status', 1)->orderByDesc('id')->first();

        return $form
            ->columns(4)
            ->schema([
                Forms\Components\Select::make('schedule_type_id')
                    ->columnSpan(2)
                    ->label('Termintyp')
                    ->required()
                    ->preload()
                    ->relationship(
                        name:'schedule_type',
                        titleAttribute: 'textde',
                        )
                    ->getOptionLabelFromRecordUsing(fn (Model $record) => "{$record->id} {$record->textde}")                
                    ->default(2),   

                Forms\Components\Select::make('survey_id')
                    ->columnStart(1)
                    ->label('Ringversuch')
                    ->required()
                    ->preload()
                    ->relationship(
                        name:'survey',
                        titleAttribute: 'id',
                        modifyQueryUsing: fn (Builder $query) => $query->orderBy('year','desc')
                        )
                     ->getOptionLabelFromRecordUsing(fn (Model $record) => " {$record->quarter} - {$record->year}  ({$record->id}) ")
                     ->default($currentSurvey?->id),



                Forms\Components\TextInput::make('remark')
                    ->label('Bemerkungen')
                    
                    ->columnSpan(4),    

            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('survey_id', 'desc') 
            ->recordTitleAttribute('schedule_type_id')
            ->columns([
                Tables\Columns\TextColumn::make('schedule_type.textde')
                    ->label('Termin'),


                TextColumn::make('survey_id')
                    ->label('Ringversuch')
                    ->formatStateUsing(function ($state, $record) {
                        $survey = $record->survey;

                        if (!$survey) {
                            return "Unbekannt ($state)";
                        }

                        // Beispiel: quartal + jahr
                        return "{$survey->quarter}. Quartal {$survey->year} ({$survey->id})";
                    }),




                Tables\Columns\TextColumn::make('remark')
                    ->label('Bemerkungen'),

            Tables\Columns\TextColumn::make('created_at')
                ->dateTime()
                ->toggleable(isToggledHiddenByDefault: true),
            Tables\Columns\TextColumn::make('updated_at')
                ->dateTime()
                ->toggleable(isToggledHiddenByDefault: true),


            ])
            ->filters([


Filter::make('aktuelles_jahr')
    ->query(function (Builder $query): Builder {
        return $query->whereHas('survey', function ($q) {
            $q->where('year', date('Y'));
        });
    })
    ->label('Aktuelles Jahr')
    ->default(),

Filter::make('letztes_jahr')
    ->query(function (Builder $query): Builder {
        return $query->whereHas('survey', function ($q) {
            $q->where('year', date('Y') - 1);
        });
    })
    ->label('Letztes Jahr'),

Filter::make('vorletztes_jahr')
    ->query(function (Builder $query): Builder {
        return $query->whereHas('survey', function ($q) {
            $q->where('year', date('Y') - 2);
        });
    })
    ->label('Vorletztes Jahr'),

            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                ->label('Neuer Ersatztermin')
                ->icon('heroicon-s-plus')
                ->modalHeading('Neuer Ersatztermin'),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                ->modalHeading('Ersatztermin bearbeiten'),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }
}
