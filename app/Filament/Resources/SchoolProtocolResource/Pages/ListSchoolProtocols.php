<?php

namespace App\Filament\Resources\SchoolProtocolResource\Pages;

use App\Filament\Resources\SchoolProtocolResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListSchoolProtocols extends ListRecords
{
    protected static string $resource = SchoolProtocolResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
