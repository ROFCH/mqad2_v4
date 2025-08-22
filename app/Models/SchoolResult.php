<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class SchoolResult extends Model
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



    public function schoolSurvey(): BelongsTo
    {
        return $this->belongsTo(SchoolSurvey::class);
    }


   public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    // school hat keine survey_id. Der Link in targets läuft über die bestellten proben in school_orders

    // public function getTargetAttribute(): ?\App\Models\Target
    // {
    //     return \App\Models\Target::where('method_id', $this->method_id)
    //         ->where('sample_id', $this->sample_id)
    //         ->where('survey_id', $this->survey_id)
    //         ->first();
    // }

    // public function getConvertedMeanAttribute(): ?float
    // {
    //     if (!$this->target || !$this->unit) {
    //         return null;
    //     }

    //     return $this->target->mean / $this->unit->conversion;
    // }


    // public function getRConvertedAttribute(): ?float
    // {
    //     $target = $this->target;
    //     $unit = $this->unit;

    //     if (
    //         !$target ||
    //         !$unit ||
    //         $target->effective_toleranceabs == 0 ||
    //         $unit->conversion == 0
    //     ) {
    //         return null;
    //     }

    //     $conversion = $unit->conversion;

    //     $convertedMean = $target->mean * $conversion;
    //     $convertedTolerance = $target->effective_toleranceabs * $conversion;

    //     return ($this->value - $convertedMean) / $convertedTolerance;
    // }
}
