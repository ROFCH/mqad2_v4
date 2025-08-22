<?php

namespace App\Livewire;

use App\Models\Address;
use App\Models\Survey;
use Illuminate\Support\Collection;
use Livewire\Component;

class ParticipationSelector extends Component
{

    public $addressId = null;


    public function updated($key, $value)
    {
        $this->submit();
    }

    public function submit()
    {
        $this->dispatch('participation-selector:updated', addressId: $this->addressId);
    }

    public function render()
    {
        return view('livewire.participation-selector');
    }
}
