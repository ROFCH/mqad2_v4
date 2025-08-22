<?php

namespace App\Filament\Resources;

use Filament\Forms;
use Filament\Tables;
use Filament\Forms\Form;
use Filament\Tables\Table;
use App\Models\SchoolOrder;
use Filament\Resources\Resource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use App\Filament\Resources\SchoolOrderResource\Pages;
use App\Filament\Resources\SchoolOrderResource\RelationManagers;

class SchoolOrderResource extends Resource
{
    protected static ?string $model = SchoolOrder::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-office-2';
    protected static ?string $navigationGroup = 'Schulen';
    protected static ?string $navigationLabel = 'Bestellungen';
    protected static ?int $navigationSort = 3;

    protected static ?string $pluralModelLabel = 'Schulen';
    protected static ?string $modelLabel = 'Schulen';

    public static function form(Form $form): Form
    {
        return $form
            ->columns(8)
            ->schema([
                Forms\Components\Select::make('school_survey_id')
                    ->relationship('schoolSurvey', 'id')
                    ->default(null)
                    ->disabled(),

                Forms\Components\TextInput::make('sample_quantity')
                    ->columnStart(1)
                    ->label('Anzahl')
                    ->numeric()
                    ->default(null),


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
                    ->helperText('Ringversuch aus dem die Zielwerte stammen')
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

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('schoolSurvey.id')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('schoolSurvey.address.name')
                    ->label('Schule')
                    ->sortable(),
                Tables\Columns\TextColumn::make('product.code')
                    ->label('Probe'),

                
                Tables\Columns\TextColumn::make('sample_quantity')
                    ->label('Anzahl'),
                
                Tables\Columns\TextColumn::make('survey_id')
                    ->label('Ringversuch für Zielwerte')
                    ->formatStateUsing(fn ($state, $record) => optional($record->survey)->quarter . '-' . optional($record->survey)->year . " ({$state})")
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
                //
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
            'index' => Pages\ListSchoolOrders::route('/'),
            'create' => Pages\CreateSchoolOrder::route('/create'),
            'edit' => Pages\EditSchoolOrder::route('/{record}/edit'),
        ];
    }
}
