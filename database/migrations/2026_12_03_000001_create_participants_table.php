<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('participants', function (Blueprint $table) {
            $table->id();
            $table->string('participant_id')->unique(); // contoh: TM-01, PL-01
            $table->string('type');                     // SOLO_1V1 | TEAM_5V5
            $table->string('display_name')->nullable();
            $table->string('region')->nullable();
            // kolom khusus SoloPlayer
            $table->string('in_game_id')->nullable();
            $table->string('rank_tier')->nullable();
            // kolom khusus EsportTeam
            $table->unsignedInteger('roster_size')->nullable();
            $table->string('captain_name')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('participants');
    }
};
