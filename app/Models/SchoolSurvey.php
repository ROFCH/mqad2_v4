<?php

namespace App\Models;

use Spatie\Activitylog\LogOptions;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;


class SchoolSurvey extends Model
{
    use HasFactory, LogsActivity;

    protected $casts = [
        'id' => 'integer',
        'address_id' => 'integer',

    ];


    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logAll();

    }


    public function address(): BelongsTo
    {
        return $this->belongsTo(Address::class);
    }

    public function schoolOrder(): HasMany
    {
        return $this->hasMany(SchoolOrder::class);
    }

        public function student(): HasMany
    {
        return $this->hasMany(Student::class);
    }


    public function students()
    {
        return $this->hasMany(Student::class);
    }


        public function schoolProtocol(): HasMany
    {
        return $this->hasMany(SchoolProtocol::class);
    }

        public function schoolResults(): HasMany
    {
        return $this->hasMany(SchoolResult::class);
    }


}


