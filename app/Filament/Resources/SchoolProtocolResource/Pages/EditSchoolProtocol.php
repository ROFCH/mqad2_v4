<?php

namespace App\Filament\Resources\SchoolProtocolResource\Pages;

use App\Filament\Resources\SchoolProtocolResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditSchoolProtocol extends EditRecord
{
    protected static string $resource = SchoolProtocolResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
