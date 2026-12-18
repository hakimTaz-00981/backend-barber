<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Voucher extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'code',
        'name',
        'description',
        'type',
        'value',
        'min_purchase',
        'max_discount',
        'quota',
        'used_count',
        'applies_to',
        'is_active',
        'valid_from',
        'valid_until',
    ];

    protected function casts(): array
    {
        return [
            'value'       => 'float',
            'min_purchase'=> 'float',
            'max_discount'=> 'float',
            'quota'       => 'integer',
            'used_count'  => 'integer',
            'is_active'   => 'boolean',
            'valid_from'  => 'date',
            'valid_until' => 'date',
        ];
    }

    public function isValid(): bool
    {
        $today = now()->toDateString();
        $withinQuota = is_null($this->quota) || $this->used_count < $this->quota;

        return $this->is_active
            && $today >= $this->valid_from->toDateString()
            && $today <= $this->valid_until->toDateString()
            && $withinQuota;
    }

    public function calculateDiscount(float $amount): float
    {
        if ($this->type === 'percentage') {
            $discount = $amount * ($this->value / 100);
            if ($this->max_discount) {
                $discount = min($discount, $this->max_discount);
            }
            return round($discount, 2);
        }

        return min($this->value, $amount);
    }
}
