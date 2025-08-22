<?php

namespace App\Filament\Resources\AddressResource\Pages;

use App\Filament\Resources\AddressResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Contracts\Support\Htmlable;



class EditAddress extends EditRecord
{
    protected static string $resource = AddressResource::class;
    
    // Überschrift leeren (statt null zurückzugeben)
    public function getHeading(): string|Htmlable
    {
        return ''; // leerer String ist erlaubt und blendet den H1-Text effektiv aus
    }

 


    protected function getHeaderActions(): array
    {
        return [
            //Actions\DeleteAction::make(),
        ];
    }
}
