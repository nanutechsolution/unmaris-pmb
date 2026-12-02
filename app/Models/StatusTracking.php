<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StatusTracking extends Model
{
    use HasFactory;

    protected $table = 'status_trackings';

    protected $fillable = [
        'user_id',
        'status_pendaftaran',
        'status_pembayaran',
        'is_locked',
        'is_synced',
    ];

    protected $casts = [
        'status_pendaftaran' => 'string',
        'status_pembayaran' => 'string',
        'is_locked' => 'boolean',
        'is_synced' => 'boolean',
    ];

    /**
     * Get the user that owns the status tracking.
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}