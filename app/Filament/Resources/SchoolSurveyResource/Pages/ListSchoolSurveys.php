<?php

namespace App\Filament\Resources\SchoolSurveyResource\Pages;

use App\Filament\Resources\SchoolSurveyResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListSchoolSurveys extends ListRecords
{
    protected static string $resource = SchoolSurveyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
