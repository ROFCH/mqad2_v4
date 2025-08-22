<?php

namespace App\Filament\Resources\AddressResource\RelationManagers;


use Filament\Forms;
use Filament\Tables;
use App\Models\Survey;
use Filament\Forms\Form;
use Filament\Tables\Table;
use PhpOffice\PhpWord\PhpWord;
use Filament\Tables\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpWord\TemplateProcessor;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Filament\Resources\RelationManagers\RelationManager;

use Carbon\Carbon;


class JournalsRelationManager extends RelationManager
{
    protected static string $relationship = 'Journals';
    protected static ?string $title = 'Ereignisse';

    public function form(Form $form): Form
    {
       
        // Ermittle die ID des neuesten aktiven Surveys
        $defaultSurveyId = Survey::where('status', 1)->max('id');
       
        return $form
            ->schema([
                Forms\Components\Select::make('journal_type_id')
                    ->label('Ereignistyp')
                    ->relationship('journaltype','textde'),

                Forms\Components\TextInput::make('sample')
                    ->columnStart(1)
                    ->label('Titel / Kurzlieferschein'),  

                    Forms\Components\TextInput::make('remark')
                    ->columnStart(1)
                    ->columnSpanFull()
                    ->label('Bemerkungen'),


                    

                    Select::make('survey_id')
                        ->label('Ringversuch')
                        ->options(
                            Survey::orderByDesc('year')
                                ->orderByDesc('quarter')
                                ->get()
                                ->mapWithKeys(fn ($survey) => [
                                    $survey->id => 'Q' . $survey->quarter . ' – ' . $survey->year . ' (ID: ' . $survey->id . ')',
                                ])
                        )
                        ->default($defaultSurveyId) // 👈 setzt die größte survey_id mit status=1 als Default
                        ->searchable()
                        ->preload()
                        ->required(),

                    Forms\Components\TextInput::make('user')
                    ->label('Benutzer'),                    
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
        ->defaultSort(function (Builder $query): Builder {
            return $query
            ->orderBy('year','desc')
            ->orderBy('quarter','desc');
            })

            ->recordTitleAttribute('sample')
            ->columns([
                Tables\Columns\TextColumn::make('journaltype.textde')
                    ->label('Ereignistyp'),
                Tables\Columns\TextColumn::make('sample')
                    ->label('Titel / Kurzlieferschein'),
                Tables\Columns\TextColumn::make('remark')
                    ->label('Bemerkung'),


                TextColumn::make('survey_id')
                    ->label('Ringversuch')
                    ->formatStateUsing(function ($state, $record) {
                        $survey = $record->survey;

                        if (!$survey) {
                            return "Unbekannt ($state)";
                        }

                        // Beispiel: quartal + jahr
                        return "{$survey->quarter}. Quartal {$survey->year} ({$survey->id})";
                    }),



                Tables\Columns\TextColumn::make('user')
                    ->label('Benutzer'),
                Tables\Columns\TextColumn::make('updated_at')
                    ->date()
                    ->toggleable(),                
                Tables\Columns\TextColumn::make('created_at')
                    ->date()
                    ->toggleable(),


            ])
            ->filters([
                //

            SelectFilter::make('survey_year')
                ->label('Jahr')
                ->options(
                    fn () => Survey::select('year')
                        ->distinct()
                        ->orderByDesc('year')
                        ->pluck('year', 'year')
                )
                ->default(Carbon::now()->year)
                ->placeholder('Alle')
                ->query(function (Builder $query, array $data): Builder {
                    $year = $data['value'] ?? null;

                    if (filled($year)) {
                        $query->whereHas('survey', fn (Builder $q) => $q->where('year', $year));
                    }

                    return $query;
                }),



            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->label('Neuer Eintrag')
                    ->icon('heroicon-s-plus')
                    ->modalHeading('Neues Ereignis'),
            ])
            ->actions([

                Action::make('Download Word')
                    ->label('Word')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->action(function (\App\Models\Journal $record) {
                        $templatePath = storage_path('app/templates/mq_journal.docx');

                        $template = new TemplateProcessor($templatePath);

                        // Platzhalter setzen
                        $template->setValue('sample', $record->sample);
                        //$template->setValue('created_at', $record->created_at->format('d.m.Y'));

                        // Adresse formatieren
                        $address = $record->address;
                        $addressBlock = collect([
                            $address->salutation,
                            $address->name,
                            $address->address,
                            $address->address2,
                            trim($address->postal_code) . ' ' . $address->city,
                        ])->filter()->implode("\n");

                        $template->setValue('address_block', $addressBlock);
                        $template->setValue('teilnehmer', $record->address->id ?? '');

                        // Temporäre Datei
                        $tempDir = storage_path('app/temp');
                        if (!file_exists($tempDir)) {
                            mkdir($tempDir, 0755, true);
                        }

                        $tempFile = $tempDir . '/journal_' . $record->id . '_' . time() . '.docx';
                        $template->saveAs($tempFile);

                        return response()->download($tempFile, 'journal_' . $record->id . '.docx', [
                            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                        ])->deleteFileAfterSend(true);
                    }),
          
    
                Tables\Actions\EditAction::make()
                    ->modalHeading('Ereignis bearbeiten'),
                Tables\Actions\DeleteAction::make(),

            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }
}
