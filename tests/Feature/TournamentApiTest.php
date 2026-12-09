<?php

namespace Tests\Feature;

use Database\Seeders\EsportSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TournamentApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(EsportSeeder::class);
    }

    public function test_get_participants_returns_seeded_data(): void
    {
        $this->getJson('/api/tournament/participants')
            ->assertOk()
            ->assertJsonCount(30)
            ->assertJsonPath('0.id', 'TM-01')
            ->assertJsonPath('0.category', 'TEAM_5V5')
            ->assertJsonPath('2.id', 'PL-01')
            ->assertJsonPath('2.category', 'SOLO_1V1');
    }

    public function test_seeded_data_has_30_rows_per_table(): void
    {
        $this->assertSame(30, \Illuminate\Support\Facades\DB::table('participants')->count());
        $this->assertSame(30, \Illuminate\Support\Facades\DB::table('match_series')->count());
        $this->assertSame(30, \Illuminate\Support\Facades\DB::table('game_rounds')->count());

        $this->getJson('/api/tournament/matches')->assertOk()->assertJsonCount(30);
    }

    public function test_post_solo_player_creates_participant(): void
    {
        $this->postJson('/api/tournament/participants/solo', [
            'displayName' => 'Fajar',
            'region' => 'SEA',
            'inGameId' => 'Fajar#99',
            'rankTier' => 'Radiant',
        ])
            ->assertCreated()
            ->assertJsonPath('displayName', 'Fajar')
            ->assertJsonPath('category', 'SOLO_1V1');

        $this->getJson('/api/tournament/participants')->assertJsonCount(31);
    }

    public function test_post_team_with_small_roster_is_rejected(): void
    {
        $this->postJson('/api/tournament/participants/team', [
            'displayName' => 'Understaffed Squad',
            'region' => 'SEA',
            'rosterSize' => 3,
            'captainName' => 'Rizky',
        ])
            ->assertStatus(422)
            ->assertJsonPath('error', 'ROSTER_INELIGIBLE')
            ->assertJsonStructure(['timestamp', 'status', 'error', 'message', 'details' => ['participantId', 'violationDetail']]);
    }

    public function test_get_unknown_match_returns_404(): void
    {
        $this->getJson('/api/tournament/matches/MCH-999')
            ->assertStatus(404)
            ->assertJsonPath('error', 'MATCH_NOT_FOUND')
            ->assertJsonPath('details.matchId', 'MCH-999');
    }

    public function test_get_match_detail_contains_rounds(): void
    {
        $this->getJson('/api/tournament/matches/MCH-001')
            ->assertOk()
            ->assertJsonPath('phase', 'FINISHED')
            ->assertJsonPath('seriesWinnerId', 'TM-01')
            ->assertJsonCount(2, 'rounds');
    }

    public function test_full_flow_schedule_live_record_rounds_and_standings(): void
    {
        $matchId = $this->postJson('/api/tournament/matches', [
            'tournamentStage' => 'QUARTER_FINAL',
            'bestOf' => 3,
            'participantAId' => 'TM-01',
            'participantBId' => 'TM-02',
        ])->assertCreated()->assertJsonPath('phase', 'SCHEDULED')->json('matchId');

        // Belum LIVE -> input skor ditolak
        $this->postJson("/api/tournament/matches/{$matchId}/rounds", [
            'participantAScore' => 13, 'participantBScore' => 10, 'durationMinutes' => 40,
        ])->assertStatus(409)->assertJsonPath('error', 'MATCH_PHASE_VIOLATION');

        // PATCH fase menjadi LIVE
        $this->patchJson("/api/tournament/matches/{$matchId}/phase", ['phase' => 'LIVE'])
            ->assertOk()
            ->assertJsonPath('phase', 'LIVE');

        // Dua ronde, A menang keduanya -> series selesai
        $this->postJson("/api/tournament/matches/{$matchId}/rounds", [
            'participantAScore' => 13, 'participantBScore' => 10, 'durationMinutes' => 40,
        ])->assertCreated()->assertJsonPath('roundNumber', 1)->assertJsonPath('roundWinnerId', 'TM-01');

        $this->postJson("/api/tournament/matches/{$matchId}/rounds", [
            'participantAScore' => 13, 'participantBScore' => 6, 'durationMinutes' => 33,
        ])->assertCreated()->assertJsonPath('roundNumber', 2);

        $this->getJson("/api/tournament/matches/{$matchId}")
            ->assertJsonPath('phase', 'FINISHED')
            ->assertJsonPath('seriesWinnerId', 'TM-01');

        $this->getJson('/api/tournament/standings?rule=GROUP_STAGE')
            ->assertOk()
            ->assertJsonPath('0.participantId', 'TM-01')
            ->assertJsonPath('0.points', 6) // 3 (MCH-001) + 3 (match baru)
            ->assertJsonPath('0.appliedRule', 'GROUP_STAGE');
    }

    public function test_patch_phase_with_invalid_value_returns_422(): void
    {
        $this->patchJson('/api/tournament/matches/MCH-002/phase', ['phase' => 'PAUSED'])
            ->assertStatus(422);
    }

    public function test_patch_finished_match_to_live_returns_409(): void
    {
        $this->patchJson('/api/tournament/matches/MCH-001/phase', ['phase' => 'LIVE'])
            ->assertStatus(409)
            ->assertJsonPath('details.attemptedAction', 'CHANGE_PHASE_TO_LIVE');
    }
}