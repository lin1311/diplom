<?php

namespace App\Http\Controllers;

use App\Models\Showtime;
use App\Models\Seat;
use App\Models\Booking;

class PublicController extends Controller
{
    public function schedule()
    {
        $showtimes = Showtime::with(['movie','hall'])->orderBy('starts_at')->get();
        return view('public.schedule', compact('showtimes'));
    }

    public function show($id)
    {
        $showtime = Showtime::with(['movie','hall'])->findOrFail($id);

        // Все места одного запроса
        $seats = Seat::where('hall_id', $showtime->hall->id)->get(['id','row','number','type']);
        // Занятые: PAID + неистёкшие HOLD
        $occupied = Booking::where('showtime_id', $showtime->id)
            ->where(function ($q) {
                $q->where('status','PAID')
                  ->orWhere(function ($q2) {
                      $q2->where('status','HOLD')->where('expires_at','>', now());
                  });
            })
            ->pluck('seat_id')->all();

        // Собираем матрицу для быстрого рендера
        $rows = $showtime->hall->rows;
        $cols = $showtime->hall->seats_per_row;
        $matrix = array_fill(0, $rows, array_fill(0, $cols, null));
        $byKey = [];
        foreach ($seats as $s) {
            $key = "{$s->row}-{$s->number}";
            $byKey[$key] = ['id'=>$s->id, 'type'=>$s->type];
            $matrix[$s->row-1][$s->number-1] = $byKey[$key];
        }

        return view('public.showtime', [
            'showtime' => $showtime,
            'matrix'   => $matrix,
            'occupied' => $occupied,
            'rows'     => $rows,
            'cols'     => $cols,
        ]);
    }
}