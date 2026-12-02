<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    use HasFactory;

    protected $table = 'payments';

    protected $fillable = [
        'personal_info_id',
        'user_id',
        'nominal',
        'bukti_pembayaran',
        'reference',
        'status_pembayaran',
    ];

    protected $casts = [
        'nominal' => 'decimal',
        'status_pembayaran' => 'string',
        'bukti_pembayaran' => 'string',
        'reference' => 'string',
    ];

    /**
     * Get the personal info that owns the payment.
     */
    public function personalInfo()
    {
        return $this->belongsTo(PersonalInfo::class, 'personal_info_id');
    }
}