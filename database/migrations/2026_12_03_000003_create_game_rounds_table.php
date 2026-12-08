<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('game_rounds', function (Blueprint $table) {
            $table->id();
            $table->string('match_id');
            $table->unsignedSmallInteger('round_number');
            $table->integer('participant_a_score');
            $table->integer('participant_b_score');
            $table->integer('duration_minutes');
            $table->string('round_winner_id')->nullable(); // null = seri
            $table->timestamps();

            $table->unique(['match_id', 'round_number']);
            $table->foreign('match_id')->references('match_id')->on('match_series')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('game_rounds');
    }
};
