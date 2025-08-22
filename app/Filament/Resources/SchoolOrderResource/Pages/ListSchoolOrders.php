<?php

namespace App\Filament\Resources\SchoolOrderResource\Pages;

use App\Filament\Resources\SchoolOrderResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListSchoolOrders extends ListRecords
{
    protected static string $resource = SchoolOrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
