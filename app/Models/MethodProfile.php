<?php

namespace App\Models;


use Illuminate\Database\Eloquent\Relations\Pivot;

class MethodProfile extends Pivot
{
    protected $table = 'method_profile';

    protected $casts = [
        'unit_id'   => 'integer',
        'sample_id' => 'integer',
    ];


    public function unit()
    {
        return $this->belongsTo(Unit::class);
    }
}