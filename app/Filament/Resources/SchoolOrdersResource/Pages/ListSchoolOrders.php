<?php

namespace App\Filament\Resources\SchoolOrdersResource\Pages;

use App\Filament\Resources\SchoolOrdersResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListSchoolOrders extends ListRecords
{
    protected static string $resource = SchoolOrdersResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
