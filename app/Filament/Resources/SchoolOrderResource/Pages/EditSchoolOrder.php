<?php

namespace App\Filament\Resources\SchoolOrderResource\Pages;

use App\Filament\Resources\SchoolOrderResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditSchoolOrder extends EditRecord
{
    protected static string $resource = SchoolOrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
