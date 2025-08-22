<?php

namespace App\Filament\Resources\SchoolResultResource\Pages;

use App\Filament\Resources\SchoolResultResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListSchoolResults extends ListRecords
{
    protected static string $resource = SchoolResultResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
