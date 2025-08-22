<?php

namespace App\Livewire;

use App\Models\Method;
use App\Models\Unit;
use Livewire\Attributes\On;
use Livewire\Component;

class NewEntry extends Component
{
    public $method_id = null;
    public $unit_id;
    public $value;
    public $sample_id = 0;
    public array $unitsMenu = [];
    public bool $isOpen = false;
    public $search = '';


    public function updated($key, $value)
    {
        if ($key == 'method_id') {
            $units = Method::query()
                ->with("substance.units.unitsymbol")
                ->find($value)
                ->substance->units;
            $this->unitsMenu = $units->pluck("unitsymbol.textde", "id")->toArray();
            $this->unit_id = $units->first()->id;
        }
    }

    #[\Livewire\Attributes\Computed]
    public function methods()
    {
        return Method::query()
            ->when($this->search, fn($query) => $query->where('number', 'like', $this->search . '%'))
            ->limit(20)
            ->get();
    }

    #[On('openNewEntryModal')]
    public function openNewEntryModal()
    {
        $this->isOpen = true;
    }

    public function submitModal()
    {
        $this->dispatch('newEntrySubmitted', method_id: $this->method_id, sample_id: $this->sample_id, unit_id: $this->unit_id, value: $this->value);
        $this->resetModal();
        $this->isOpen = false;
    }

    public function render()
    {
        return view('livewire.new-entry');
    }

    private function resetModal()
    {
        $this->method_id = null;
        $this->unit_id = null;
        $this->value = null;
        $this->sample_id = null;
    }
}
