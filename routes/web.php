<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\AdminController;
use App\Http\Middleware\AdminBasicAuth;

Route::get('/', [PublicController::class, 'schedule'])->name('home');
Route::get('/showtimes/{id}', [PublicController::class, 'show'])->name('showtime.view');

Route::post('/bookings', [BookingController::class, 'hold'])->name('booking.hold');                 // HOLD одного места
Route::post('/bookings/{code}/pay', [BookingController::class, 'pay'])->name('booking.pay');        // оплата одного
Route::get('/tickets/{code}', [BookingController::class, 'ticket'])->name('ticket.view');

Route::post('/bookings/{code}/cancel', [BookingController::class, 'cancel'])->name('booking.cancel');
Route::post('/bookings/pay-batch', [BookingController::class, 'payBatch'])->name('booking.payBatch');

Route::middleware([AdminBasicAuth::class])->group(function () {
    Route::get('/admin', [AdminController::class, 'dashboard'])->name('admin');
    Route::post('/admin/showtimes', [AdminController::class, 'createShowtime'])->name('admin.showtimes.create');
    Route::post('/admin/showtimes/{id}/toggle', [AdminController::class, 'toggleShowtime'])->name('admin.showtimes.toggle');
    Route::delete('/admin/showtimes/{id}', [AdminController::class, 'deleteShowtime'])->name('admin.showtimes.delete');
});