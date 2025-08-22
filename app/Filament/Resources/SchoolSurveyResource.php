<?php

namespace App\Filament\Resources;

use Filament\Forms;
use Filament\Tables;
use Filament\Forms\Form;
use Filament\Tables\Table;
use App\Models\SchoolSurvey;
use Filament\Resources\Resource;
use Filament\Tables\Columns\ToggleColumn;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use App\Filament\Resources\SchoolSurveyResource\Pages;
use App\Filament\Resources\SchoolSurveyResource\RelationManagers;

class SchoolSurveyResource extends Resource
{
    protected static ?string $model = SchoolSurvey::class;

    // Navigation settings
    protected static ?string $navigationIcon = 'heroicon-o-building-office-2';
    protected static ?string $navigationGroup = 'Schulen';
    protected static ?string $navigationLabel = 'Schulringversuche';
    protected static ?int $navigationSort = 1;


    protected static ?string $pluralModelLabel = 'Schulringversuche';
    protected static ?string $modelLabel = 'Schulringversuch';




    public static function form(Form $form): Form
    {
        return $form
            ->columns(8)
            ->schema([
                Forms\Components\Select::make('address_id')
                    ->relationship('address', 'name')
                    ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->id} - {$record->name} - {$record->address}- {$record->address2} - {$record->city}")
                    ->default(null)
                    ->searchable()
                    ->columnspan(4)
                    ->label('Schule')
                    ->helperText('Neue Schulen im Adressmenü eingeben.'),
                Forms\Components\DatePicker::make('shipping')
                    ->label('Versand der Proben')
                    ->default(now())
                    ->columnStart(1),
                Forms\Components\DatePicker::make('evaulation')
                    ->label('Versand der Auswertungen'),
                Forms\Components\TextInput::make('remarks')
                    ->columnStart(1)
                    ->default(null)
                    ->columnspan(4)
                    ->label('Bemerkungen'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([

                Tables\Columns\TextColumn::make('id')
                    ->label('Nummer')
                    ->sortable(),


                Tables\Columns\TextColumn::make('address.name')
                    ->label('Schule')
                    ->sortable(),
                Tables\Columns\TextColumn::make('shipping')
                    ->date('d.m.Y')
                    ->alignCenter()  
                    ->label('Versand der Proben'),
                Tables\Columns\TextColumn::make('evaulation')
                    ->date('d.m.Y')
                    ->alignCenter()  
                    ->label('Versand der Auswertungen'),

                Tables\Columns\TextColumn::make('remarks')
                    ->label('Bemerkungen')
                    ->limit(20) 
                    ->tooltip(fn ($record) => $record->remarks),

                ToggleColumn::make('aktiv') 
                    ->default(true),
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
            RelationManagers\SchoolOrderRelationManager::class,
            RelationManagers\SchoolProtocolRelationManager::class,
            RelationManagers\StudentRelationManager::class,
            RelationManagers\SchoolResultsRelationManager::class,
            
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSchoolSurveys::route('/'),
            'create' => Pages\CreateSchoolSurvey::route('/create'),
            'edit' => Pages\EditSchoolSurvey::route('/{record}/edit'),
        ];
    }
}
