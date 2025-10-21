<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    protected $guarded = [];

    // чтобы expires_at был Carbon, а не строка
    protected $casts = [
        'expires_at' => 'datetime',
    ];

    // --- НУЖНЫЕ СВЯЗИ ---
    public function showtime()
    {
        return $this->belongsTo(Showtime::class);
    }

    public function seat()
    {
        return $this->belongsTo(Seat::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
