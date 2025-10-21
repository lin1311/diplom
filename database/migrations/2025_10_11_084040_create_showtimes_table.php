<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('showtimes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hall_id')->constrained('cinema_halls')->cascadeOnDelete();
            $table->foreignId('movie_id')->constrained('movies')->cascadeOnDelete();
            $table->dateTime('starts_at');                    // начало сеанса
            $table->decimal('price_base', 8, 2)->default(0);  // базовая цена места
            $table->enum('status', ['OPEN', 'PAUSED'])->default('PAUSED'); // продажи открыты/пауза
            $table->timestamps();

            $table->index(['hall_id', 'starts_at']);
            $table->index(['movie_id', 'starts_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('showtimes');
    }
};