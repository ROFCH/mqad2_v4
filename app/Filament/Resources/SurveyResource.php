<?php

namespace App\Filament\Resources;

use Carbon\Carbon;
use Filament\Forms;
use Filament\Tables;
use App\Models\Survey;
use Filament\Forms\Form;
use Filament\Tables\Table;
use Filament\Resources\Resource;
use Filament\Forms\Components\DatePicker;
use Illuminate\Database\Eloquent\Builder;
use App\Filament\Resources\SurveyResource\Pages;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use App\Filament\Resources\SurveyResource\RelationManagers;
use Filament\Forms\Set;

class SurveyResource extends Resource
{
    protected static ?string $model = Survey::class;

    protected static ?string $navigationIcon = 'heroicon-o-calendar';
    protected static ?string $navigationLabel = 'Ringversuchstermine';

    protected static ?string $pluralModelLabel = 'Ringversuchstermine';
    protected static ?string $modelLabel = 'Ringversuchstermin';





    public static function form(Form $form): Form
    {


// Hole den letzten Survey
$lastSurvey = Survey::orderByDesc('id')->first();

$nextQuarter = 1;
$nextYear = now()->year;

if ($lastSurvey) {
    $lastQuarter = $lastSurvey->quarter;
    $lastYear = $lastSurvey->year;

    if ($lastQuarter < 4) {
        $nextQuarter = $lastQuarter + 1;
        $nextYear = $lastYear;
    } else {
        $nextQuarter = 1;
        $nextYear = $lastYear + 1;
    }
}


        return $form
            ->columns(8)
            ->schema([
                Forms\Components\TextInput::make('quarter')
                    ->label('Quartal')
                    ->numeric()
                    ->default($nextQuarter),
                Forms\Components\TextInput::make('year')
                    ->label('Jahr')
                    ->numeric()
                    ->default($nextYear),

                Forms\Components\TextInput::make('suffix')
                    ->label('Suffix')
                    ,


                DatePicker::make('shipping')
                    ->label('Versand')
                    ->helperText('Dienstag')
                    ->columnstart(1)
                    ->live() // optional, beschleunigt Interaktion
                    ->afterStateUpdated(function (Set $set, $state) {
                        if ($state) {
                            $set('closing', Carbon::parse($state)->addDays(13)->toDateString());
                            $set('replacementdate', Carbon::parse($state)->addDays(13)->toDateString());
                            $set('reminder', Carbon::parse($state)->addDays(24)->toDateString());
                            $set('end', Carbon::parse($state)->addWeeks(5)->toDateString());
                        }
                    }),

                Forms\Components\DatePicker::make('closing')
                    ->label('Einsendeschluss')
                    ->helperText('Montag'),
                Forms\Components\DatePicker::make('replacementdate')
                    ->label('Ersatztermin')
                    ->helperText('Montag'),
                Forms\Components\DatePicker::make('reminder')
                    ->label('Nach Mahnung'),    
                Forms\Components\DatePicker::make('end')
                    ->label('Abschluss'),
                Forms\Components\Toggle::make('status')
                    ->label('Status: aktiv')
                    ->helperText('Aktive Ringversuche werden in den Filtern angezeigt.')
                    ->default(true)
                    ->columnstart(1)
                    ->columnspan(2),
                Forms\Components\Toggle::make('regular')
                    ->label('Regulärer Ringversuch')
                    ->columnspan(2)
                    ->default(true)
                    ->helperText('Wird für alle Teilnehmer und alle Proben angeboten.'),
                Forms\Components\TextInput::make('online_id')
                    ->label('Online ID')
                    ->numeric()
                    ->columnstart(1)
                    ->nullable(),

                Forms\Components\Toggle::make('def_survey')
                    ->label('Standard-Ringversuch')
                    ->helperText('Wird als Standard bei den Eingabemasken verwendet.')
                    ->default(false)
                    
                    ->columnspan(2),
                Forms\Components\TextInput::make('remark')
                    ->columnstart(1)
                    ->columnspan(4)
                    ->label('Bemerkung'),
                    


            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            
        ->query(
            static::getEloquentQuery()
                ->orderByRaw('(year * 100 + quarter) DESC')
        )


            ->columns([

                Tables\Columns\TextColumn::make('id'),
                Tables\Columns\TextColumn::make('year')
                    ->label('Jahr')
                    ,
                
                Tables\Columns\TextColumn::make('quarter')
                    ->label('Quartal')
                    ,
                Tables\Columns\TextColumn::make('suffix')
                    ->label('Suffix')
                    ,
                Tables\Columns\TextColumn::make('shipping')
                    ->label('Versand')
                    ->date('D d.m.Y') ,
                Tables\Columns\TextColumn::make('closing')
                    ->label('Einsendeschluss')
                    ->date('D d.m.Y') ,
                Tables\Columns\TextColumn::make('replacementdate')
                    ->label('Ersatztermin')
                    ->date('D d.m.Y') ,
                    Tables\Columns\TextColumn::make('reminder')
                    ->label('Nach Mahnung')
                    ->date('D d.m.Y') ,    
                Tables\Columns\TextColumn::make('end')
                ->date('D d.m.Y') ,
                Tables\Columns\CheckboxColumn::make('status')
                    ,
                Tables\Columns\CheckboxColumn::make('regular')
                    ,    
                Tables\Columns\CheckboxColumn::make('def_survey')
                    ,        
                Tables\Columns\TextColumn::make('remarks')
                    ->searchable(),
                Tables\Columns\TextColumn::make('online_id')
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
            'index' => Pages\ListSurveys::route('/'),
            'create' => Pages\CreateSurvey::route('/create'),
            'edit' => Pages\EditSurvey::route('/{record}/edit'),
        ];
    }
}
