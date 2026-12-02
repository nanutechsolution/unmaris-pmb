<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SiakadSyncLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'pendaftar_id',
        'sync_key',
        'status',
        'error_message',
        'retry_count',
        'max_retries',
        'nim_sementara',
    ];
}
