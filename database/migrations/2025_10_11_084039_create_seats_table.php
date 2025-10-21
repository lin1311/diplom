<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hall_id')->constrained('cinema_halls')->cascadeOnDelete();
            $table->unsignedSmallInteger('row');               // № ряда (1..N)
            $table->unsignedSmallInteger('number');            // № места в ряду (1..M)
            $table->enum('type', ['VIP', 'REG'])->default('REG');
            $table->decimal('base_price_mod', 8, 2)->default(0); // наценка/скидка к базовой цене
            $table->unique(['hall_id', 'row', 'number']);      // одно место в зале — единственное
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seats');
    }
};
