<?php

namespace App\Filament\Resources\SchoolSurveyResource\RelationManagers;

use Filament\Forms;
use Filament\Tables;
use Filament\Forms\Form;
use Filament\Tables\Table;
use Forms\Components\TextInput;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Filament\Resources\RelationManagers\RelationManager;

class StudentRelationManager extends RelationManager
{
    protected static string $relationship = 'student';

    protected static ?string $title = 'Lernende';

    public function form(Form $form): Form
    {
        return $form
            ->columns(8)
            ->schema([

                Forms\Components\TextInput::make('id')
                    ->disabled()
                    ->numeric(),
                Forms\Components\TextInput::make('name')
                    ->columnStart(1)
                    ->columnSpan(3)
                    ->maxLength(250)
                    ->default(null),
            ]);
            


    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('school_survey_id')
            ->columns([



                Tables\Columns\TextColumn::make('id'),
                Tables\Columns\TextColumn::make('name'),
                
            ])
            ->filters([
                //
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }
}
