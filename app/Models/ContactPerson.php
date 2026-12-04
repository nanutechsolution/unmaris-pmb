<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContactPerson extends Model
{
    protected $table = 'contact_persons';

    protected $fillable = ['name', 'position', 'phone', 'email', 'is_active', 'sort_order'];

    protected $casts = ['is_active' => 'boolean'];
}
