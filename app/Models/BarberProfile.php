<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BarberProfile extends Model
{
    protected $fillable = [
        'user_id',
        'nickname',
        'bio',
        'experience_years',
        'rating',
        'total_reviews',
        'total_bookings',
        'is_available',
        'specialization',
    ];

    protected function casts(): array
    {
        return [
            'rating'          => 'float',
            'is_available'    => 'boolean',
            'experience_years'=> 'integer',
            'total_reviews'   => 'integer',
            'total_bookings'  => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
