<?php

namespace App\Filament\Resources\OneprotocolResource\Pages;

use App\Filament\Resources\OneprotocolResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListOneprotocols extends ListRecords
{
    protected static string $resource = OneprotocolResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
