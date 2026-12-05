<?php

namespace App\Models;

use Spatie\Permission\Models\Permission as SpatiePermission;

class Permission extends SpatiePermission
{
    protected $fillable = [
        'name',
        'guard_name',
        'module',
        'label',
        'is_dangerous',
        'sort_order',
    ];

    protected $casts = [
        'is_dangerous' => 'boolean',
        'sort_order' => 'integer',
    ];
}
