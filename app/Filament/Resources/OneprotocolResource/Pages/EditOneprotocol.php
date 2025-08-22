<?php

namespace App\Filament\Resources\OneprotocolResource\Pages;

use App\Filament\Resources\OneprotocolResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditOneprotocol extends EditRecord
{
    protected static string $resource = OneprotocolResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
