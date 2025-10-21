<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

// Модели проекта
use App\Models\User;
use App\Models\CinemaHall;
use App\Models\Seat;
use App\Models\Movie;
use App\Models\Showtime;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        // 1) Администратор
        User::updateOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name'     => 'Admin',
                'password' => Hash::make('password'), // для демо
                'role'     => 'admin',
            ]
        );

        // 2) Залы
        $hall1 = CinemaHall::create([
            'name'          => 'Зал 1',
            'rows'          => 10,
            'seats_per_row' => 12,
            'is_active'     => true,
        ]);

        $hall2 = CinemaHall::create([
            'name'          => 'Зал 2',
            'rows'          => 8,
            'seats_per_row' => 10,
            'is_active'     => false,
        ]);

        // 3) Места для каждого зала
        foreach ([$hall1, $hall2] as $hall) {
            for ($r = 1; $r <= $hall->rows; $r++) {
                for ($n = 1; $n <= $hall->seats_per_row; $n++) {
                    Seat::create([
                        'hall_id'        => $hall->id,
                        'row'            => $r,
                        'number'         => $n,
                        'type'           => ($r <= 2 ? 'VIP' : 'REG'), // первые 2 ряда — VIP
                        'base_price_mod' => ($r <= 2 ? 300 : 0),       // наценка для VIP
                    ]);
                }
            }
        }

        // 4) Фильмы
        $m1 = Movie::create([
            'title'         => 'Тёмная комедия',
            'description'   => 'Ироничная история с неожиданными поворотами.',
            'duration_min'  => 105,
            'age_rating'    => '16+',
            'poster_url'    => null,
        ]);

        $m2 = Movie::create([
            'title'         => 'Фантастика',
            'description'   => 'Приключения в далёкой галактике.',
            'duration_min'  => 128,
            'age_rating'    => '12+',
            'poster_url'    => null,
        ]);

        // 5) Сеансы
        Showtime::create([
            'hall_id'    => $hall1->id,
            'movie_id'   => $m1->id,
            'starts_at'  => now()->addHours(2),
            'price_base' => 500,
            'status'     => 'OPEN',
        ]);

        Showtime::create([
            'hall_id'    => $hall1->id,
            'movie_id'   => $m2->id,
            'starts_at'  => now()->addDay(),
            'price_base' => 600,
            'status'     => 'OPEN',
        ]);
    }
}
