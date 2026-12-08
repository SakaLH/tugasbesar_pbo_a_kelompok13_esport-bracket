<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('match_series', function (Blueprint $table) {
            $table->id();
            $table->string('match_id')->unique(); // contoh: MCH-001
            $table->string('tournament_stage');
            $table->unsignedSmallInteger('best_of');
            $table->string('participant_a_id');
            $table->string('participant_b_id');
            $table->string('phase')->default('SCHEDULED'); // SCHEDULED | LIVE | DISPUTED | FINISHED
            $table->timestamps();

            $table->foreign('participant_a_id')->references('participant_id')->on('participants');
            $table->foreign('participant_b_id')->references('participant_id')->on('participants');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('match_series');
    }
};
