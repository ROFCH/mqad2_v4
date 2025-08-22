<?php

namespace App\Filament\Resources;

use Filament\Forms;
use Filament\Tables;
use Filament\Forms\Form;
use Filament\Tables\Table;
use App\Models\SchoolResult;
use Filament\Resources\Resource;
use Filament\Forms\Components\Select;
use Illuminate\Database\Eloquent\Builder;
use Filament\Forms\Components\Placeholder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use App\Filament\Resources\SchoolResultResource\Pages;
use App\Filament\Resources\SchoolResultResource\RelationManagers;

class SchoolResultResource extends Resource
{
    protected static ?string $model = SchoolResult::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';
    protected static ?string $navigationGroup = 'Schulen';
    protected static ?string $navigationLabel = 'Schulresultate';
    protected static ?int $navigationSort = 5;

    public static function form(Form $form): Form
    {
        return $form
            ->columns(8)
            ->schema([
                Forms\Components\Select::make('school_survey_id')
                    ->relationship('schoolSurvey', 'id')
                    ->default(null),

                Forms\Components\TextInput::make('student_id')
                    ->columnStart(1)
                    ->numeric()
                    ->default(null),

                Placeholder::make('method_info')
                    ->columnStart(1)
                    ->columnSpan(2)
                    ->label('Methode')
                    ->content(function ($record) {
                        $number = $record?->method?->number;
                        $sub = $record?->method?->substancede;
                        $instr = $record?->method?->instrumentde;

                        if ($number || $sub || $instr) {
                            $parts = [];

                            if ($number) {
                                $parts[] = "{$number}:";
                            }

                            if ($sub) {
                                $parts[] = $sub;
                            }

                            if ($instr) {
                                $parts[] = $instr;
                            }

                            return implode(' ', [$parts[0] ?? '', implode(', ', array_slice($parts, 1))]);
                        }

                        return 'Nicht verfügbar';
                    }),

                Forms\Components\Select::make('device_id')
                    ->columnstart(1)
                    ->label('Zusatzmethode')
                    ->columnSpan(2)
                    ->options(
                        \App\Models\Device::all()->pluck('textde', 'id')->mapWithKeys(
                            fn($text, $id) => [$id => "{$text} ({$id})"]
                        )
                    )
                    ->searchable()
                    ->nullable(),

                Forms\Components\TextInput::make('device_num')
                    ->label('Gerätenummer')
                    ->maxLength(10)
                    ->default(null),


                Forms\Components\TextInput::make('sample_id')
                    ->columnStart(1)
                    ->type('number')
                    ->numeric()
                    ->step(1),

                Select::make('unit_id')
                    ->label('Einheit')
                    ->placeholder('')
                    ->options(function ($record) {
                        $substanceId = $record?->method?->substance_id;

                        if (!$substanceId) {
                            return [];
                        }

                        return \App\Models\Unit::where('substance_id', $substanceId)
                            ->orderBy('sort')
                            ->get()
                            ->mapWithKeys(fn($unit) => [
                                $unit->id => optional($unit->unitSymbol)?->textde . " ({$unit->id})",
                            ]);
                    })


                    ->nullable(),

                Forms\Components\TextInput::make('value')
                    ->label('Wert')
                    ->numeric()
                    ->reactive()
                    ->nullable(),


            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('schoolSurvey.id')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('student_id')
                    ->numeric()
                    ->sortable(),
                                Tables\Columns\TextColumn::make('method.substance.product.code')
                ->label('Probe')
                ->sortable()
                ->searchable(),
                Tables\Columns\TextColumn::make('sample_id')
                    ->label('Probe Nr'),
                Tables\Columns\TextColumn::make('method_id'),
                Tables\Columns\TextColumn::make('method.substance.textde')
                ->label('Substanz')
                ->searchable()
                ->sortable(),
            Tables\Columns\TextColumn::make('method.instrument.textde')
                ->label('Gerät')
                ->sortable(),      
                Tables\Columns\TextColumn::make('method.number')
                ->sortable(),          


                Tables\Columns\TextColumn::make('value')
                    ->numeric()
                    ->sortable(),


            Tables\Columns\TextColumn::make('unit.unitsymbol.textde')
                ->label('Einheit'),
            
            Tables\Columns\TextColumn::make('device_num')
                ->label('Gerätenummer')
                ->searchable(),
            Tables\Columns\TextColumn::make('device.textde')
                ->label('Zusatzmethode'),    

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
            'index' => Pages\ListSchoolResults::route('/'),
            'create' => Pages\CreateSchoolResult::route('/create'),
            'edit' => Pages\EditSchoolResult::route('/{record}/edit'),
        ];
    }
}
