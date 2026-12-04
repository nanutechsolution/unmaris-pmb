<?php

namespace App\Models;

use Illuminate\Database\Eloquent\BelongsTo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WilayahDistrict extends Model
{
    protected $fillable = [
        'regency_code',
        'code',
        'name',
    ];

    public function regency(): BelongsTo
    {
        return $this->belongsTo(WilayahRegency::class, 'regency_code', 'code');
    }

    public function villages(): HasMany
    {
        return $this->hasMany(WilayahVillage::class, 'district_code', 'code');
    }
}
