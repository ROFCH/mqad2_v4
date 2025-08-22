<?php

namespace App\Filament\Resources\SchoolResultResource\Pages;

use App\Filament\Resources\SchoolResultResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditSchoolResult extends EditRecord
{
    protected static string $resource = SchoolResultResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
