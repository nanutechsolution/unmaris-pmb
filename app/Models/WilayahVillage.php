<?php

namespace App\Models;

use Illuminate\Database\Eloquent\BelongsTo;
use Illuminate\Database\Eloquent\Model;

class WilayahVillage extends Model
{
    protected $fillable = [
        'district_code',
        'code',
        'name',
        'postal_code',
    ];

    public function district(): BelongsTo
    {
        return $this->belongsTo(WilayahDistrict::class, 'district_code', 'code');
    }
}
