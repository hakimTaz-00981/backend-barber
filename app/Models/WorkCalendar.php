<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkCalendar extends Model
{
    protected $table = 'work_calendar';

    protected $fillable = [
        'barber_id',
        'work_date',
        'start_time',
        'end_time',
        'status',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'work_date' => 'date',
        ];
    }

    public function barber(): BelongsTo
    {
        return $this->belongsTo(User::class, 'barber_id');
    }

    public function isAvailable(): bool
    {
        return $this->status === 'available';
    }
}
