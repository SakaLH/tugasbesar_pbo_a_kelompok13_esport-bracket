<?php

use App\Http\Controllers\TournamentController;
use Illuminate\Support\Facades\Route;

// Prefix "/api" ditambahkan otomatis oleh Laravel (lihat bootstrap/app.php),
// sehingga URL akhirnya: /api/tournament/...
Route::prefix('tournament')->controller(TournamentController::class)->group(function () {
    Route::get('/participants', 'participants');
    Route::post('/participants/solo', 'registerSolo');
    Route::post('/participants/team', 'registerTeam');

    Route::get('/matches', 'matches');
    Route::get('/matches/{matchId}', 'showMatch');
    Route::post('/matches', 'scheduleMatch');
    Route::patch('/matches/{matchId}/phase', 'updatePhase');
    Route::post('/matches/{matchId}/rounds', 'recordRound');

    Route::get('/standings', 'standings');
});
