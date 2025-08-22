<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;
use App\Models\Unit;
use Illuminate\Support\Facades\Log;

class Target extends Model
{

    use HasFactory, LogsActivity;

    protected $casts = [
        'id' => 'integer',
        'survey_id' => 'integer',
        'method_id' => 'integer',
        'statustarget_id' => 'integer',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logAll();

    }

    public function statustarget(): BelongsTo
    {
        return $this->belongsTo(Statustarget::class);
    }

    public function method(): BelongsTo
    {
        return $this->belongsTo(Method::class);
    }

    public function survey(): BelongsTo
    {
        return $this->belongsTo(Survey::class);
    }

    public function results(): HasMany
    {
        return $this->hasMany(Result::class, 'method_id','method_id')
            ->where('sample_id', $this->sample_id);
    }

public function getSiUnitSymbolTextAttribute(): ?string
{
    $substanceId = $this->method->substance_id ?? null;
    if (! $substanceId) {
        return null;
    }

    $siUnit = Unit::with('unitSymbol')
        ->where('substance_id', $substanceId)
        ->orderBy('sort', 'asc')   // oder ->where('sort', 1)
        ->first();

    return $siUnit?->unitSymbol?->textde;
}


}
