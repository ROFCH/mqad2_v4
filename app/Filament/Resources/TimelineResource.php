<?php

namespace App\Filament\Resources;

use Filament\Forms;
use Filament\Tables;
use App\Models\Survey;
use App\Models\Timeline;
use Filament\Forms\Form;
use Filament\Tables\Table;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Actions\ExportAction;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;
use App\Filament\Exports\TimelineExporter;
use App\Filament\Resources\TimelineResource\Pages;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use App\Filament\Resources\TimelineResource\RelationManagers;

class TimelineResource extends Resource
{
    protected static ?string $model = Timeline::class;

    protected static ?string $navigationIcon = 'heroicon-o-circle-stack';
    protected static ?string $navigationGroup = 'Daten zur Adresse';
    protected static ?string $navigationLabel = 'Verlauf';


    protected static ?string $pluralModelLabel = 'Verlauf';
    protected static ?string $modelLabel = 'Verlaufs-Eintrag';

    public static function form(Form $form): Form
    {
        return $form
            ->columns(columns: 8)        
            ->schema([

Forms\Components\Placeholder::make('address_display')
    ->label('Adresse')
    ->content(fn ($record) => $record->address ? "[{$record->address->id}] {$record->address->name}" : '-'),



                Forms\Components\TextInput::make('title')
                    ->columnStart(1)
                    ->columnSpan(4)
                    ->maxLength(60),

                Forms\Components\Textarea::make('text')
                    ->label('Text')
                    ->columnStart(1)
                    ->columnSpan(4)
                    ->maxLength(254)
                    ->rows(2),

                Forms\Components\TextInput::make('remark')
                    ->label('Bemerkungen')
                    ->columnStart(1)
                    ->columnSpan(4)
                    ->maxLength(254),

                Forms\Components\TextInput::make('user')
                    ->columnStart(1)
                    ->maxLength(10),

                Forms\Components\Select::make('survey_id')
                    ->columnStart(1)
                    ->label('Ringversuch')
                    ->relationship(
                        name: 'survey',
                        titleAttribute: 'id', // wird überschrieben durch getOptionLabelFromRecordUsing
                        modifyQueryUsing: fn ($query) => $query->orderByDesc('id') // höchste ID zuerst
                    )
                    ->getOptionLabelFromRecordUsing(function ($record) {
                        return "Q{$record->quarter} – {$record->year} ({$record->id})";
                    }),



            ]);
    }

    public static function table(Table $table): Table
    {
        return $table

        ->defaultSort(function (Builder $query): Builder {
            return $query
            ->orderBy('survey_id','desc')
            ->orderBy('address_id','asc');
            })


            ->columns([


                Tables\Columns\TextColumn::make('address_id')
                    ->sortable()
                    ,
                Tables\Columns\TextColumn::make('address.name')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('title')
                    ->searchable(),
                // Tables\Columns\TextColumn::make('quarter')
                //     ->numeric()
                //     ->sortable(),
                // Tables\Columns\TextColumn::make('year')
                //     ->numeric()
                //     ->sortable(),
                Tables\Columns\TextColumn::make('text')
                    ->searchable()
                    ->formatStateUsing(fn (string $state) => str($state)->limit(60, '…')),
                Tables\Columns\TextColumn::make('remark')
                    ->searchable(),
                Tables\Columns\TextColumn::make('user')
                    ->searchable(),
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

                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(),


                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),    
            ])
            ->filters([
                
                            SelectFilter::make('survey_year')
                ->label('Jahr')
                ->options(
                    fn () => Survey::select('year')
                        ->distinct()
                        ->orderByDesc('year')
                        ->pluck('year', 'year')
                )
                ->default(now()->year)
                ->placeholder('Alle')
                ->query(function (Builder $query, array $data): Builder {
                    $year = $data['value'] ?? null;

                    if (filled($year)) {
                        $query->whereHas('survey', fn (Builder $q) => $q->where('year', $year));
                    }

                    return $query;
                }),



            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])

            ->headerActions([
                ExportAction::make()->exporter(TimelineExporter::class),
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
            'index' => Pages\ListTimelines::route('/'),
            'create' => Pages\CreateTimeline::route('/create'),
            'edit' => Pages\EditTimeline::route('/{record}/edit'),
        ];
    }
}
