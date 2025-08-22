<?php

namespace App\Filament\Resources\TranslationResource\Pages;

use App\Filament\Resources\TranslationResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditTranslation extends EditRecord
{
    protected static string $resource = TranslationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // In der Tabelle mit den Übersetzungen ist das Löschen nicht sinnvoll, da es zu Inkonsistenzen führen kann.
            //Actions\DeleteAction::make(),
        ];
    }
}
