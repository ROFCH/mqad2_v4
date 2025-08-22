<?php

namespace App\Livewire;

use App\Models\Address;
use App\Models\Device;
use App\Models\Method;
use App\Models\Protocol;
use App\Models\Result;
use App\Models\Survey;
use App\Models\Target;
use App\Models\Unit;
use Flux\Flux;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Attributes\Validate;
use Livewire\Component;

class FastEntry extends Component
{
    public ?Address $address = null;
    public Survey $survey;

    public $loading = false;

    #[Url(keep: true, history: true)]
    public $address_id;
    public $survey_id;
    public $type = 'insert';

    #[Validate([
        'data.*.value' => 'nullable|numeric',
    ], message: [
        'numeric' => 'Zahl eingeben'
    ])]
    public array $data = [];
    public Collection $units;
    public $targets = [];
    public $protocolItems;

    public array $deviceNames = [];

    #[Computed]
    public function getUnitSymbol($unit_id)
    {
        return $this->units->where('id', $unit_id)->first()?->unitsymbol->textde;
    }

    #[On('rowEdited')]
    public function rowEdited($id, $data)
    {
        $this->data[$id] = array_merge($this->data[$id], $data);
        $this->refreshHelperData();
        $this->dispatch('all-rows-updated', rows: $this->data);
    }

    #[On('newEntrySubmitted')]
    public function addNewEntry($method_id, $value, $sample_id, $unit_id)
    {
        $method = Method::query()->find($method_id);

        $this->data[time()] = $this->defaultRow([
            'id' => '__' . time(),
            'code' => $method->substance->product->code,
            'substance' => $method->substance->textde,
            'instrument' => $method->instrument->textde,
            'method_number' => $method->number,
            'method_id' => $method_id,
            'unit_id' => $unit_id,
            'value' => $value,
            'sample_id' => $sample_id,
        ]);

        $this->refreshHelperData();
    }


    #[On('participation-selector:updated')]
    public function participationSelectorUpdated($addressId): void
    {
        $this->loading = true;

        $this->address_id = $addressId;

        $this->data = [];
        $this->protocolItems = [];

        $this->dispatch('participation-selector:load-data');
    }

    #[On('participation-selector:load-data')]
    public function loadData(): void
    {
        $this->address = Address::find($this->address_id);

        if (!$this->address) {
            Flux::toast('Kein Teilnehmer mit der #' . $this->address_id . ' gefunden.', variant: 'danger', duration: 1500);
            $this->address_id = null;
            return;
        }

        $this->survey = Survey::query()
            ->where('status', 1)
            ->orderBy('year', 'DESC')
            ->orderBy('quarter', 'DESC')
            ->latest()
            ->first();

        $results = Result::query()
            ->with('method.substance.product')
            ->with('method.instrument')
            ->with('unit.unitsymbol')
            ->with('device')
            ->where('address_id', $this->address_id)
            ->where('survey_id', $this->survey->id)
            ->get();

        if ($results->count() > 0) {
            $this->type = 'update';
            $this->data = $this->mapResultsData($results);
        } else {
            $this->protocolItems = $this->loadProtocol();
            $this->data = $this->mapProtocolData($this->protocolItems);
        }
        $this->refreshHelperData();

        $this->dispatch('all-rows-updated', rows: $this->data);

        $this->loading = false;
        $this->dispatch('focus-first-input');

    }

    public function submit()
    {
        $this->validate();

        $results = collect($this->data)->map(fn($d) => [
            'id' => $d['id'],
            'survey_id' => $this->survey->id,
            'address_id' => $this->address_id,
            'staff_id' => $d['staff_id'],
            'method_num' => $d['method_number'],
            'sample_id' => $d['sample_id'],
            'method_id' => $d['method_id'],
            'unit_id' => $d['unit_id'],
            'value' => $d['value'],
            'additional_value' => $d['additional_value'],
            'device_num' => $d['device_num'],
            'device_id' => $d['device_id'],
            'serialnumber' => (!empty(trim($d['serialnumber']))) ? $d['serialnumber'] : null,
            'department' => $d['department'],
            'room_num' => $d['room_num'],
            'year' => $this->survey->year,
            'quarter' => $this->survey->quarter,
        ]);

        if ($this->type == 'insert') {
            // create all new entry
            DB::table('results')->insert(
                $results->map(fn($row) => Arr::except($row, 'id'))->values()->all()
            );
        }
        if ($this->type == 'update') {
            $results->each(function ($result) {
                if (str($result['id'])->startsWith('__')) {
                    // create new modal entry
                    unset($result['id']);
                    DB::table('results')->insert($result);
                } else {
                    // update results
                    DB::table('results')
                        ->where('id', $result['id'])
                        ->update($result);
                }
            });
        }

        Flux::toast(variant: 'success', text: 'Resultate für Teilnehmer ' . $this->address_id . ' gespeichert.');
        $this->redirect(route('fast-entry'), navigate: true);
    }

    #[Computed]
    public function getDeviceName($id)
    {
        if ($id == 0) {
            return $id;
        }

        return $this->deviceNames[$id] ?? 'Device not found';
    }

    #[Computed]
    public function getToleranceStatus($dataItem)
    {
        if (!empty($dataItem['value']) && !is_numeric($dataItem['value'])) {
            return '<span class="text-red-500">⚠️ ungültiger Wert</flux:text>';
        }
        $target = null;
        $unit = $this->units->where('id', $dataItem['unit_id'])->first();

        $value = $dataItem['value'] * ($unit->conversion ?? 1);

        if ($value && is_numeric($value)) {
            $target = $this->targets->filter(function ($target) use ($dataItem) {
                return $dataItem['method_id'] == $target->method_id && $dataItem['sample_id'] == $target->sample_id;
            })
                ->first();
        }

        if (!$target) {
            return '⚠️ Kein Zielwert gefunden';
        }

        $mean = $target->mean;
        $tolerance = $target->effective_toleranceabs;

        if (!is_numeric($mean) || !is_numeric($tolerance)) {
            return '⚠️ Ungültige Zielwertdaten';
        }

        $diff = abs($value - $mean);

        return $diff <= $tolerance
            ? '✅ Innerhalb der Toleranz'
            : "❌ Abweichung:<br> {$diff} > Toleranz: {$tolerance}";
    }


    public function mount()
    {
        $this->loading = true;

        if ($this->address_id) {
            $this->participationSelectorUpdated($this->address_id);
        }
    }

    #[On('requestEditModal')]
    public function openEditModal($id)
    {
        $this->dispatch('openEditModal', data: $this->data[$id]);
    }

    public function render()
    {
        return view('livewire.fast-entry');
    }

    private function loadProtocol()
    {
        $protocols = Protocol::query()
            ->with('method.substance.product')
            ->with('method.instrument')
            ->with('unit.unitsymbol')
            ->with('device')
            ->where('address_id', $this->address->id)
            ->where(function ($q) {
                $q->where(function ($q) {
                    $q->whereRaw('(start_year * 10 + start_quarter) <= ?', [$this->survey->year . $this->survey->quarter]); // 20253
                });
            })
            ->where(function ($q) {
                $q->where('stop_year', 0)
                    ->orWhereRaw('(stop_year * 10 + stop_quarter) >= ?', [$this->survey->year . $this->survey->quarter]); // 20253
            })
            ->get();
        return $protocols;
    }


    private function loadDeviceNames()
    {
        $deviceIds = collect($this->data)
            ->pluck('device_id')
            ->filter(fn($id) => $id > 0)
            ->unique()
            ->toArray();

        return Device::query()
            ->whereIn('id', $deviceIds)
            ->get()
            ->pluck('textde', 'id')
            ->toArray();
    }

    private function loadTargets()
    {
        $methodIds = collect($this->data)->pluck('method_id')->toArray();
        return Target::query()
            ->whereIn('method_id', $methodIds)
            ->where('survey_id', $this->survey->id)
            ->get();
    }

    public function defaultRow($overwrites = [])
    {
        $defaults = [
            'id' => null,
            'code' => null,
            'substance' => null,
            'instrument' => null,
            'method_number' => null,
            'staff_id' => 0,
            'sample_id' => 0,
            'unit_id' => null,
            'value' => null,
            'additional_value' => null,
            'device_num' => null,
            'device_id' => null,
            'method_id' => null,
            'serialnumber' => null,
            'department' => null,
            'room_num' => null,
        ];
        return array_merge($defaults, $overwrites);
    }

    private function loadUnits()
    {
        return Unit::query()
            ->with('unitsymbol')
            ->whereIn('id', collect($this->data)->pluck('unit_id'))
            ->get();
    }

    private function refreshHelperData()
    {
        $this->units = $this->loadUnits();
        $this->deviceNames = $this->loadDeviceNames();
        $this->targets = $this->loadTargets();
    }

    private function mapProtocolData(Collection $protocolItems)
    {
        return $protocolItems
            ->sortBy([
                ['method.substance.product.code', 'asc'],
                ['device_num', 'asc'],
                ['method.substance.sort', 'asc'],
                ['method.substance.textde', 'asc'],
                ['method.sort_protocol', 'asc'],
                ['method.instrument.textde', 'asc'],
            ])
            ->mapWithKeys(function ($item) {
                return [
                    $item['id'] => $this->defaultRow([
                        'id' => $item->id,
                        'code' => $item->method->substance->product->code,
                        'substance' => $item->method->substance->textde,
                        'instrument' => $item->method->instrument->textde,
                        'method_id' => $item->method->id,
                        'method_number' => $item->method->number,
                        'unit_id' => $item->unit_id,
                        'device_id' => $item->device_id,
                        'device_num' => $item->device_num,
                        'serialnumber' => $item->Serialnumber,
                        'department' => $item->department,
                    ])
                ];
            })->toArray();
    }

    private function mapResultsData(\Illuminate\Database\Eloquent\Collection $results)
    {
        return $results
            ->sortBy([
                ['method.substance.product.code', 'asc'],
                ['device_num', 'asc'],
                ['method.substance.sort', 'asc'],
                ['method.substance.textde', 'asc'],
                ['method.sort_protocol', 'asc'],
                ['method.instrument.textde', 'asc'],
            ])
            ->mapWithKeys(function ($item) {
                return [
                    $item['id'] => $this->defaultRow([
                        'id' => $item->id,
                        'code' => $item->method->substance->product->code,
                        'substance' => $item->method->substance->textde,
                        'instrument' => $item->method->instrument->textde,
                        'method_id' => $item->method->id,
                        'method_number' => $item->method->number,
                        'unit_id' => $item->unit_id,
                        'device_id' => $item->device_id,
                        'device_num' => $item->device_num,
                        'serialnumber' => $item->Serialnumber,
                        'department' => $item->department,
                        'value' => $item->value,
                    ])
                ];
            })->toArray();
    }
}
