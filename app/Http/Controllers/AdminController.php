<?php

namespace App\Http\Controllers;

use App\Models\Showtime;
use App\Models\Movie;
use App\Models\CinemaHall;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function dashboard()
    {
        $showtimes = Showtime::with(['movie','hall'])->orderBy('starts_at','desc')->limit(50)->get();
        $movies = Movie::orderBy('title')->get();
        $halls  = CinemaHall::orderBy('name')->get();

        return view('admin.dashboard', compact('showtimes','movies','halls'));
    }

    public function createShowtime(Request $req)
    {
        $data = $req->validate([
            'movie_id'   => ['required','exists:movies,id'],
            'hall_id'    => ['required','exists:cinema_halls,id'],
            'starts_at'  => ['required','date'],
            'price_base' => ['required','numeric','min:0'],
        ]);
        $data['status'] = 'OPEN';
        Showtime::create($data);

        return back()->with('ok','Сеанс создан');
    }

    public function toggleShowtime($id)
    {
        $s = Showtime::findOrFail($id);
        $s->update(['status' => $s->status === 'OPEN' ? 'PAUSED' : 'OPEN']);
        return back()->with('ok','Статус переключён');
    }

    public function deleteShowtime($id)
    {
        $s = Showtime::findOrFail($id);
        $s->delete();
        return back()->with('ok','Сеанс удалён');
    }
}
