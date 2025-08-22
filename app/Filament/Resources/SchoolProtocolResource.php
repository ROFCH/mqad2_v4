<?php

namespace App\Filament\Resources;

use Filament\Forms;
use Filament\Tables;
use Filament\Forms\Form;
use Filament\Tables\Table;
use App\Models\SchoolProtocol;
use Filament\Resources\Resource;
use Filament\Forms\Components\Select;
use Illuminate\Database\Eloquent\Builder;
use Filament\Forms\Components\Placeholder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use App\Filament\Resources\SchoolProtocolResource\Pages;
use App\Filament\Resources\SchoolProtocolResource\RelationManagers;

class SchoolProtocolResource extends Resource
{
    protected static ?string $model = SchoolProtocol::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';
     protected static ?string $navigationGroup = 'Schulen';
    protected static ?string $navigationLabel = 'Schulprotokolle';
     protected static ?int $navigationSort = 4;

    public static function form(Form $form): Form
    {
        return $form
            ->columns(8)
            ->schema([
                Forms\Components\TextInput::make('school_survey_id')
                    ->label('Schulringversuch')
                    
                    ->disabled(),
               

                Forms\Components\TextInput::make('method_id')
                    ->columnStart(1)
                    ->label('Methode ID')
                    ->disabled(),


                Placeholder::make('method_info')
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
                ->columnStart(1)
                ->label('Zusatzmethode')
                ->columnSpan(2)
                ->options(
                    \App\Models\Device::all()->pluck('textde', 'id')->mapWithKeys(
                        fn ($text, $id) => [$id => "{$text} ({$id})"]
                    )
                )
                ->searchable()
                ->nullable(),

                Forms\Components\TextInput::make('device_num')
                    
                    ->label('Gerätenummer')
                    ->maxLength(10)
                    ,


                Forms\Components\TextInput::make('sample_id')
                    ->label('Probenummer')
                    ->columnStart(1)
                    ->type('number')
                    ->numeric()
                    ->step(1),

                Select::make('unit_id')
                    ->label('Einheit')
                    ->options(function ($record) {
                        $substanceId = $record?->method?->substance_id;

                        if (!$substanceId) {
                            return [];
                        }

                        return \App\Models\Unit::where('substance_id', $substanceId)
                            ->orderBy('sort')
                            ->get()
                            ->mapWithKeys(fn ($unit) => [
                                $unit->id => optional($unit->unitSymbol)?->textde . " ({$unit->id})",
                            ]);
                    })
                    ->nullable(),




                    
                






            ]);
    }

    public static function table(Table $table): Table
    {
        return $table


            ->defaultSort(function (Builder $query): Builder {
                return $query
                    ->join('methods', 'school_protocols.method_id', '=', 'methods.id')
                    ->join('substances', 'methods.substance_id', '=', 'substances.id')
                    ->join('products', 'substances.product_id', '=', 'products.id') 
                    ->OrderBy('school_protocols.school_survey_id')
                    ->orderBy('products.code')
                    ->orderBy('school_protocols.device_num')
                    ->orderBy('substances.sort')
                    ->orderBy('substances.textde')
                    ->select('school_protocols.*');
            })

            ->columns([
                Tables\Columns\TextColumn::make('schoolSurvey.id')
                    ->label('Schulringversuch')
                    
                    ->sortable(),

                Tables\Columns\TextColumn::make('method.substance.product.code')
                    ->label('Probe')
                    ->searchable()
                    ,
                Tables\Columns\TextColumn::make('method.substance.textde')
                    ->label('Substanz')
                    ->sortable(),
                Tables\Columns\TextColumn::make('method.instrument.textde')
                    ->label('Gerät')
                    ->sortable()
                    ->searchable(),    
                Tables\Columns\TextColumn::make('method.number')
                    ->label('Methode NUM')
                    ->sortable(), 

                Tables\Columns\TextColumn::make('sample_id')
                    ->numeric()
                    ->sortable(),

                Tables\Columns\TextColumn::make('method_id')
                    ->label('Methode ID')
                    //->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),     
                Tables\Columns\TextColumn::make('device.textde')
                    ->label('Zusatzmethode'),

                Tables\Columns\TextColumn::make('device_num')
                    ->label('Gerätenummer')
                    ->toggleable(),     

                Tables\Columns\TextColumn::make('unit.unitSymbol.textde')
                    ->label('Einheit'),




              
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
            'index' => Pages\ListSchoolProtocols::route('/'),
            'create' => Pages\CreateSchoolProtocol::route('/create'),
            'edit' => Pages\EditSchoolProtocol::route('/{record}/edit'),
        ];
    }
}
