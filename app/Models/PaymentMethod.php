<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PaymentMethod extends Model
{
    protected $fillable = [
        'code',
        'name',
        'account_number',
        'account_holder',
        'instructions',
        'is_active',
        'is_cash',
        'sort_order',
    ];

    protected $casts = ['is_active' => 'boolean', 'is_cash' => 'boolean'];

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order');
    }

    /** Bank-transfer methods applicants can upload proof for. */
    public function scopeTransfer(Builder $query): Builder
    {
        return $query->active()->where('is_cash', false);
    }

    /** The configured cash method, if any (officer-recorded payments). */
    public function scopeCash(Builder $query): Builder
    {
        return $query->active()->where('is_cash', true);
    }

    public function isCash(): bool
    {
        return (bool) $this->is_cash;
    }
}
