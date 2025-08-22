<?php

namespace App\Models;

use Spatie\Activitylog\LogOptions;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Student extends Model
{
    use HasFactory, LogsActivity;

    protected $casts = [
        'id' => 'integer',
        'school_survey_id' => 'integer',


    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logAll();

    }

    public function schoolResult(): HasMany
    {
        return $this->hasMany(SchoolResult::class);
    }

    public function schoolSurvey(): BelongsTo
    {
        return $this->belongsTo(SchoolSurvey::class);
    }

    public function schoolResults()
    {
        return $this->hasMany(SchoolResult::class, 'student_id', 'id');
    }

}
