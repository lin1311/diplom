<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Showtime extends Model
{
    protected $guarded = [];

    // Чтобы $s->starts_at был объектом даты
    protected $casts = [
        'starts_at' => 'datetime',
    ];

    public function movie()
    {
        return $this->belongsTo(Movie::class);
    }

    public function hall()
    {
        return $this->belongsTo(CinemaHall::class, 'hall_id');
    }
}
