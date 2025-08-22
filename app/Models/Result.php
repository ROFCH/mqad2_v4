<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class Result extends Model
{
    
    use LogsActivity;
    public $timestamps = true;
    
    protected $casts = [
        'id' => 'integer',
        'survey_id' => 'integer',
        'address_id' => 'integer',
        'method_id' => 'integer',
        'unit_id' => 'integer',
    ];


    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logAll();

    }


    public function address(): BelongsTo
    {
        return $this->belongsTo(Address::class);
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }


    public function method(): BelongsTo
    {
        return $this->belongsTo(Method::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function survey(): BelongsTo
    {
        return $this->belongsTo(Survey::class);
    }

    // public function target()
    // {
    //     return \App\Models\Target::where('method_id', $this->method_id)
    //         ->where('sample_id', $this->sample_id)
    //         ->where('survey_id', $this->survey_id)
    //         ->first();
    // }
    // Direkt, wird durch eine Eloquent-Beziehung ersetzt

    // public function target()
    // {
    //     return $this->hasOne(Target::class, 'method_id', 'method_id')
    //         ->whereColumn('sample_id', 'sample_id')
    //         ->whereColumn('survey_id', 'survey_id'); 
    // }
    // hat irgendwie nicht richtig funktioniert


    public function getTargetAttribute(): ?\App\Models\Target
    {
        return \App\Models\Target::where('method_id', $this->method_id)
            ->where('sample_id', $this->sample_id)
            ->where('survey_id', $this->survey_id)
            ->first();
    }

    public function getConvertedMeanAttribute(): ?float
    {
        if (!$this->target || !$this->unit) {
            return null;
        }

        return $this->target->mean / $this->unit->conversion;
    }





    public function getRConvertedAttribute(): ?float
    {
        $target = $this->target;
        $unit = $this->unit;

        if (
            !$target ||
            !$unit ||
            $target->effective_toleranceabs == 0 ||
            $unit->conversion == 0
        ) {
            return null;
        }

        $conversion = $unit->conversion;

        $convertedMean = $target->mean * $conversion;
        $convertedTolerance = $target->effective_toleranceabs * $conversion;

        return ($this->value - $convertedMean) / $convertedTolerance;
    }


}
