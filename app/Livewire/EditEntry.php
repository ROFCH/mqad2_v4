<?php

namespace App\Livewire;

use App\Models\Device;
use App\Models\Method;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

class EditEntry extends Component
{
    public ?int $dataId = null;
    public bool $isOpen = false;
    public string $substance = '';
    public array $unitsMenu = [];
    public array $data = [];
    public string $deviceSearch = '';
    public array $modalData = [];

    #[Computed]
    public function devices()
    {
        return Device::query()
            ->when($this->deviceSearch, fn($query) => $query->where('textde', 'like', '%' . $this->deviceSearch . '%')->orWhere('id', 'like', $this->deviceSearch . '%'))
            ->get()
            ->prepend(
                new Device(['id' => 0, 'textde' => ''])
            );
    }

    public function resetModal()
    {
        $this->isOpen = false;
        $this->modalData = [
            'value' => '',
            'staff_id' => '',
            'sample_id' => '',
            'unit_id' => '',
            'additional_value' => '',
            'device_num' => '',
            'device_id' => '',
            'method_id' => '',
            'serialnumber' => '',
            'department' => '',
            'room_num' => '',
        ];
    }

    public function submit()
    {
        $this->dispatch('rowEdited', id: $this->dataId, data: $this->modalData);
        $this->resetModal();
    }

    #[On('openEditModal')]
    public function openEditModal($data): void
    {
        $this->resetModal();
        $this->substance = $data['substance'];
        $this->dataId = $data['id'];

        $this->assignModalData($data);

        // Calculate units menu for edit modal
        $units = Method::query()
            ->with("substance.units.unitsymbol")
            ->find($data['method_id'])
            ->substance->units;
        $this->unitsMenu = $units->pluck("unitsymbol.textde", "id")->toArray();
        $this->isOpen = true;
    }


    public function render()
    {
        return view('livewire.edit-entry');
    }

    private function assignModalData($data)
    {
        $this->modalData['value'] = $data['value'];
        $this->modalData['staff_id'] = $data['staff_id'];
        $this->modalData['sample_id'] = $data['sample_id'];
        $this->modalData['unit_id'] = $data['unit_id'];
        $this->modalData['additional_value'] = $data['additional_value'];
        $this->modalData['device_num'] = $data['device_num'];
        $this->modalData['device_id'] = $data['device_id'];
        $this->modalData['method_id'] = $data['method_id'];
        $this->modalData['serialnumber'] = $data['serialnumber'];
        $this->modalData['department'] = $data['department'];
        $this->modalData['room_num'] = $data['room_num'];
    }

}
