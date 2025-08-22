<?php

namespace App\Filament\Resources\SchoolSurveyResource\RelationManagers;

use Filament\Forms;
use Filament\Tables;
use Filament\Forms\Form;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Filament\Resources\RelationManagers\RelationManager;

class SchoolOrderRelationManager extends RelationManager
{
    protected static string $relationship = 'schoolOrder';

    protected static ?string $title = 'Bestellungen';


    public function form(Form $form): Form
    {
        return $form
            ->schema([

                Forms\Components\TextInput::make('sample_quantity')
                    ->default(1)
                    ->numeric(),    


                Forms\Components\Select::make('product_id')
                    ->optionsLimit(200)
                    ->columnSpan(2)
                    ->label('Probe')
                    ->required()
                    ->preload()
                    ->searchable()
                    ->relationship(
                        name:'product',
                        titleAttribute: 'code',
                        modifyQueryUsing: fn (Builder $query) => $query->where('sample',">",0)->orderBy('code'))
                    ->getOptionLabelFromRecordUsing(fn (Model $record) => "{$record->code} {$record->textde}"),    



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

            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('product.code')
                    ->label('Probe'),
                Tables\Columns\TextColumn::make('sample_quantity')
                    ->label('Anzahl'),
                
                Tables\Columns\TextColumn::make('survey_id')
                    ->label('Ringversuch für Zielwerte')
                    ->formatStateUsing(fn ($state, $record) => optional($record->survey)->quarter . '-' . optional($record->survey)->year . " ({$state})")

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
