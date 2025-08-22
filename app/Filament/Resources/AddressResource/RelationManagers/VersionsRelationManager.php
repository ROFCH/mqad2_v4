<?php

namespace App\Filament\Resources\AddressResource\RelationManagers;

use Filament\Forms;
use Filament\Tables;
use App\Models\Survey;
use App\Models\Version;
use Filament\Forms\Form;
use Filament\Tables\Table;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Select;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Filament\Resources\RelationManagers\RelationManager;
use Illuminate\Support\Facades\Auth;

class VersionsRelationManager extends RelationManager
{
    protected static string $relationship = 'versions';
    protected static ?string $title = 'Auswertungs-Version';


    public function form(Form $form): Form
    {

        // Ermittle die ID des neuesten aktiven Surveys
        $defaultSurveyId = Survey::where('status', 1)->max('id');
        

        return $form
            ->columns(4)
            
            ->schema([

                Forms\Components\Hidden::make('user_id')
                    ->default(fn () => Auth::id()),

                Forms\Components\TextInput::make('version')
                ->columnStart(1)
                ->label('Version')
                ->numeric()
                ->default(function (callable $get) {
                        //$surveyId = $get('survey_id'); // Holt den aktuellen survey_id-Wert aus dem Form-Zustand
                        $addressId = $this->getOwnerRecord()->id; // Holt die aktuelle address_id
                        $defaultSurveyId = Survey::where('status', 1)->max('id'); //default survey_id

                        if (!$defaultSurveyId || !$addressId) {
                            return 1;
                        }

                        $maxVersion = Version::where('survey_id', $defaultSurveyId)
                            ->where('address_id', $addressId)
                            ->max('version');

                        return ($maxVersion ?? 0) + 1;
                    })
                
                ,

                Forms\Components\TextInput::make('remark')
                    ->columnStart(1)
                    ->columnSpan(4)
                    ->label('Bemerkung'),

                Select::make('survey_id')
                    ->columnStart(1)
                    ->columnSpan(2)
                    ->label('Ringversuch')
                    ->options(
                        Survey::orderByDesc('year')
                            ->orderByDesc('quarter')
                            ->get()
                            ->mapWithKeys(fn ($survey) => [
                                $survey->id => 'Q' . $survey->quarter . ' – ' . $survey->year . ' (ID: ' . $survey->id . ')',
                            ])
                    )
                    ->default($defaultSurveyId) 
                    ->searchable()
                    ->preload()
                    ->required(),
                



            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('address_id')



            ->columns([



                Tables\Columns\TextColumn::make('version'),

                Tables\Columns\TextColumn::make('remark')
                    ->label('Bemerkung'),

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

                Tables\Columns\TextColumn::make('user.name')
                    ->label('Erstellt von'),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                ->label('Neuer Eintrag')
                ->icon('heroicon-s-plus')
                ->modalHeading('Neue Auswertungs-Version'),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                ->modalHeading('Auswertungs-Version bearbeiten'),
                //Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }
}
