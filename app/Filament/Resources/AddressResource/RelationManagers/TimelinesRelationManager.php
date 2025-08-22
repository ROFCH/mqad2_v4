<?php

namespace App\Filament\Resources\AddressResource\RelationManagers;

use Filament\Forms;
use Filament\Tables;
use Filament\Forms\Form;
use Filament\Tables\Table;
use Filament\Tables\Filters\Filter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Filament\Resources\RelationManagers\RelationManager;

class TimelinesRelationManager extends RelationManager
{
    protected static string $relationship = 'timelines';
    protected static ?string $title = 'Verlauf';

    public function form(Form $form): Form
    {
        return $form
            ->columns(3)
            ->schema([
                Forms\Components\TextInput::make('title')
                    ->label('Titel')
                    ->columnSpanFull()
                    ->required()
                    ->maxLength(255),
                Forms\Components\Textarea::make('text')
                    ->columnSpanFull()
                        ->label('Beschreibung')
                        ->rows(5),    
                Forms\Components\TextInput::make('remark')
                    ->label('Bemerkung')
                    ->columnSpanFull(),
                        
                      

                Forms\Components\TextInput::make('user')
                    ->columnStart(1)
                    ->label('MQ Mitarbeiter')
                    ->columnSpan(1),
                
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

            ->defaultSort(function (Builder $query): Builder {
                return $query
                    ->orderBy('year', 'desc')
                    ->orderBy('quarter', 'desc');
            })
            ->recordTitleAttribute('title')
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


                Tables\Columns\TextColumn::make('title')
                    ->label('Titel'),
                Tables\Columns\TextColumn::make('text')
                    ->searchable()
                    ->label('Beschreibung')
                    ->formatStateUsing(fn(string $state) => str($state)->limit(60, '…')),

                Tables\Columns\TextColumn::make('remark')
                    ->searchable()
                    ->label('Bemerkung')
                    ->formatStateUsing(fn(string $state) => str($state)->limit(60, '…')),

                Tables\Columns\TextColumn::make('user')
                    ->label('MQ Mitarbeiter')
                    ->searchable(),

                Tables\Columns\TextColumn::make('updated_at')
                    ->date('d.m.Y')
                    ->sortable()
                    
                    ->toggleable(),


                Tables\Columns\TextColumn::make('created_at')
                    
                    ->date('d.m.Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),


            ])
            ->filters([
                Filter::make('survey_year')
                    ->label('Aktuelles und letztes Jahr')
                    ->query(function (Builder $query): Builder {
                        return $query->whereHas('survey', function (Builder $q) {
                            $q->where('year', '>=', date('Y') - 1);
                        });
                    })
                    ->default(),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->label('Neuer Eintrag')
                    ->icon('heroicon-s-plus')
                    ->modalHeading('Neuer Verlaufseintrag'),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->modalHeading('Verlaufs-Eintrag bearbeiten'),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }
}
