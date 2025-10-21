<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Showtime;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class BookingController extends Controller
{
    /**
     * Создать HOLD-бронь для одного места.
     */
    public function hold(Request $request)
    {
        $data = $request->validate([
            'showtime_id' => ['required', 'integer', 'exists:showtimes,id'],
            'seat_id'     => ['required', 'integer', 'exists:seats,id'],
        ]);

        $ttlMinutes = (int) (config('booking.hold_ttl', env('BOOKING_HOLD_TTL', 10)));

        $booking = DB::transaction(function () use ($data, $ttlMinutes) {
            // Блокируем запись сеанса, чтобы исключить гонки
            $showtime = Showtime::whereKey($data['showtime_id'])->lockForUpdate()->firstOrFail();

            // Продажи должны быть открыты
            if ($showtime->status !== 'OPEN') {
                abort(422, 'Продажи на паузе');
            }

            // Проверяем занятость места (оплачено или активный HOLD)
            $busy = Booking::where('showtime_id', $data['showtime_id'])
                ->where('seat_id', $data['seat_id'])
                ->where(function ($q) {
                    $q->where('status', 'PAID')
                      ->orWhere(function ($q2) {
                          $q2->where('status', 'HOLD')
                             ->where('expires_at', '>', now());
                      });
                })
                ->exists();

            if ($busy) {
                abort(409, 'Место уже занято');
            }

            // Создаём HOLD
            return Booking::create([
                'showtime_id' => $data['showtime_id'],
                'seat_id'     => $data['seat_id'],
                'code'        => (string) Str::uuid(),
                'status'      => 'HOLD',
                'expires_at'  => now()->addMinutes($ttlMinutes),
            ]);
        });

        return response()->json([
            'ok'     => true,
            'code'   => $booking->code,
            'expire' => $booking->expires_at->toDateTimeString(),
        ], 201);
    }

    /**
     * Отменить HOLD по коду.
     */
    public function cancel(string $code)
    {
        $b = Booking::where('code', $code)->firstOrFail();

        if ($b->status === 'HOLD') {
            $b->update(['status' => 'CANCELLED']);
            return response()->json(['ok' => true], 200);
        }

        return response()->json(['ok' => false, 'error' => 'Нельзя отменить оплаченный или отсутствующий HOLD'], 409);
    }

    /**
     * Оплатить одну бронь по коду, с генерацией QR (SVG).
     */
    public function pay(string $code)
    {
        $b = Booking::where('code', $code)->firstOrFail();

        // Нельзя оплатить просроченный HOLD
        if ($b->status === 'HOLD' && $b->expires_at && $b->expires_at->isPast()) {
            return response()->json(['ok' => false, 'error' => 'Срок брони истёк'], 410);
        }

        // Если уже оплачено — возвращаем ссылку на билет
        if ($b->status === 'PAID') {
            return response()->json([
                'ok'     => true,
                'message'=> 'Уже оплачен',
                'ticket' => route('ticket.view', $b->code),
            ], 200);
        }

        // Подтверждаем оплату
        $b->update(['status' => 'PAID']);

        // Генерируем QR (SVG) если ещё нет
        if (!$b->qrcode_path) {
            $text = route('ticket.view', $b->code);
            $svg  = QrCode::format('svg')->size(300)->margin(1)->generate($text);
            $path = "qrcodes/{$b->code}.svg";
            Storage::disk('public')->put($path, $svg);
            $b->update(['qrcode_path' => "storage/{$path}"]);
        }

        return response()->json([
            'ok'     => true,
            'ticket' => route('ticket.view', $b->code),
        ], 200);
    }

    /**
     * Оплатить несколько броней разом.
     * Ожидает { codes: [uuid, uuid, ...] } и возвращает список ссылок на билеты.
     */
    public function payBatch(Request $request)
    {
        $data = $request->validate([
            'codes'   => ['required', 'array', 'min:1'],
            'codes.*' => ['string', 'uuid'],
        ]);

        $tickets = [];

        foreach ($data['codes'] as $code) {
            // Переиспользуем pay() — он возвращает JSON Response
            $res = $this->pay($code);

            // Если любая из оплат падает — возвращаем ошибку целиком
            if ($res->getStatusCode() >= 400) {
                return $res;
            }

            $payload = json_decode($res->getContent(), true);
            if (!empty($payload['ticket'])) {
                $tickets[] = $payload['ticket'];
            }
        }

        return response()->json(['ok' => true, 'tickets' => $tickets], 200);
    }

    /**
     * Страница билета по коду (только для оплаченной брони).
     */
    public function ticket(string $code)
    {
        $b = Booking::with(['showtime.movie', 'showtime.hall', 'seat'])
            ->where('code', $code)
            ->firstOrFail();

        if ($b->status !== 'PAID') {
            return response('Бронь не оплачена или истекла.', 409);
        }

        return view('public.ticket', ['b' => $b]);
    }
}