<?php

namespace App\Filament\Resources\SchoolOrdersResource\Pages;

use App\Filament\Resources\SchoolOrdersResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditSchoolOrders extends EditRecord
{
    protected static string $resource = SchoolOrdersResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
