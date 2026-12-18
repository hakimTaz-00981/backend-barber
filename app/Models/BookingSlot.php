<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class BookingSlot extends Model
{
    protected $fillable = [
        'barber_id',
        'slot_date',
        'start_time',
        'end_time',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'slot_date' => 'date',
        ];
    }

    public function barber(): BelongsTo
    {
        return $this->belongsTo(User::class, 'barber_id');
    }

    public function booking(): HasOne
    {
        return $this->hasOne(Booking::class, 'booking_slot_id');
    }

    public function isAvailable(): bool
    {
        return $this->status === 'available';
    }
}
