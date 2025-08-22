<?php

namespace App\Filament\Resources\SchoolSurveyResource\Pages;

use App\Filament\Resources\SchoolSurveyResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditSchoolSurvey extends EditRecord
{
    protected static string $resource = SchoolSurveyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            //Actions\DeleteAction::make(),
        ];
    }
}
