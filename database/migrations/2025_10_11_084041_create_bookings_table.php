<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('showtime_id')->constrained('showtimes')->cascadeOnDelete();
            $table->foreignId('seat_id')->constrained('seats')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->uuid('code')->unique();                 // уникальный код билета (UUID)
            $table->string('qrcode_path')->nullable();      // путь к QR png (storage)
            $table->enum('status', ['HOLD','PAID','CANCELLED'])->default('HOLD');
            $table->dateTime('expires_at')->nullable();     // TTL для HOLD
            $table->timestamps();

            // Часто useful индекс для поиска активных броней по сеансу/месту
            $table->index(['showtime_id', 'seat_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
