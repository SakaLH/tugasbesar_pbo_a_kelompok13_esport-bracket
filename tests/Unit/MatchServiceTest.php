<?php

namespace Tests\Unit;

use App\Domain\EsportTeam;
use App\Enums\MatchPhase;
use App\Exceptions\MatchNotFoundException;
use App\Exceptions\MatchPhaseViolationException;
use App\Exceptions\RosterIneligibleException;
use App\Repositories\InMemoryMatchRepository;
use App\Services\MatchService;
use App\Strategy\GroupStagePointRule;
use App\Strategy\PlayoffBonusPointRule;
use PHPUnit\Framework\TestCase;

/**
 * Port dari MatchServiceTest.java. Murni unit test (tanpa database / HTTP).
 */
class MatchServiceTest extends TestCase
{
    private MatchService $matchService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->matchService = new MatchService(
            new InMemoryMatchRepository(),
            [new GroupStagePointRule(), new PlayoffBonusPointRule()]
        );
    }

    public function test_enum_match_phase_behaviors_work_as_expected(): void
    {
        $this->assertTrue(MatchPhase::LIVE->allowsScoreInput());
        $this->assertFalse(MatchPhase::SCHEDULED->allowsScoreInput());
        $this->assertFalse(MatchPhase::DISPUTED->allowsScoreInput());
        $this->assertFalse(MatchPhase::FINISHED->allowsScoreInput());

        $this->assertTrue(MatchPhase::DISPUTED->requiresAdminReview());
        $this->assertFalse(MatchPhase::LIVE->requiresAdminReview());
    }

    public function test_esport_team_validation_throws_roster_ineligible_when_under_minimum_size(): void
    {
        try {
            $this->matchService->registerEsportTeam('Understaffed Squad', 'SEA', 3, 'Rizky');
            $this->fail('RosterIneligibleException seharusnya dilempar');
        } catch (RosterIneligibleException $ex) {
            $this->assertNotEmpty($ex->getParticipantId());
            $this->assertStringContainsString('minimal 5', $ex->getViolationDetail());
        }
    }

    public function test_team_without_captain_is_rejected(): void
    {
        $this->expectException(RosterIneligibleException::class);
        (new EsportTeam('TM-X', 'No Captain', 'SEA', 5, ' '))->validateRosterRule();
    }

    public function test_solo_player_registration_succeeds_when_valid(): void
    {
        $player = $this->matchService->registerSoloPlayer('Fajar', 'SEA', 'Fajar#99', 'Radiant');
        $this->assertSame('SOLO_1V1', $player->getCategory());
        $this->assertSame('Fajar', $player->getDisplayName());
    }

    public function test_group_stage_point_rule_computes_league_points(): void
    {
        $rule = new GroupStagePointRule();
        $this->assertSame(3, $rule->computePoints(1, 0, 2));  // menang
        $this->assertSame(1, $rule->computePoints(0, 0, 0));  // seri
        $this->assertSame(0, $rule->computePoints(0, 1, -2)); // kalah
    }

    public function test_playoff_bonus_point_rule_adds_bonus_on_clean_sweep(): void
    {
        $rule = new PlayoffBonusPointRule();
        $this->assertSame(5, $rule->computePoints(1, 0, 2));  // menang 2-0 (+2 bonus)
        $this->assertSame(4, $rule->computePoints(1, 0, 1));  // menang 2-1 (3 + bonus selisih ronde 1)
        $this->assertSame(0, $rule->computePoints(0, 1, -2)); // kalah
    }

    public function test_record_round_throws_phase_violation_when_match_is_not_live(): void
    {
        $scheduled = $this->matchService->scheduleMatch('QUARTER_FINAL', 3, 'TM-01', 'TM-02');

        try {
            $this->matchService->recordRoundResult($scheduled->getMatchId(), 13, 10, 40);
            $this->fail('MatchPhaseViolationException seharusnya dilempar');
        } catch (MatchPhaseViolationException $ex) {
            $this->assertSame($scheduled->getMatchId(), $ex->getMatchId());
            $this->assertSame(MatchPhase::SCHEDULED, $ex->getCurrentPhase());
            $this->assertSame('RECORD_ROUND_SCORE', $ex->getAttemptedAction());
        }
    }

    public function test_get_match_by_id_throws_match_not_found_exception_for_unknown_id(): void
    {
        try {
            $this->matchService->getMatchById('MCH-999');
            $this->fail('MatchNotFoundException seharusnya dilempar');
        } catch (MatchNotFoundException $ex) {
            $this->assertSame('MCH-999', $ex->getMatchId());
        }
    }

    public function test_recording_clinching_rounds_finishes_series_and_updates_standings(): void
    {
        $r1 = $this->matchService->recordRoundResult('MCH-002', 13, 5, 35);
        $this->assertSame(1, $r1->getRoundNumber());
        $this->assertSame('TM-02', $r1->getRoundWinnerId());

        $this->matchService->recordRoundResult('MCH-002', 13, 8, 39);
        $updated = $this->matchService->getMatchById('MCH-002');
        $this->assertSame(MatchPhase::FINISHED, $updated->getPhase());
        $this->assertCount(2, $updated->getRounds());

        $playoffStandings = $this->matchService->getStandings('PLAYOFF_BONUS');
        $this->assertNotEmpty($playoffStandings);
        $this->assertSame(5, $playoffStandings[0]['points']);
    }

    public function test_finished_match_cannot_change_phase_except_to_disputed(): void
    {
        $this->expectException(MatchPhaseViolationException::class);
        $this->matchService->updateMatchPhase('MCH-001', MatchPhase::LIVE);
    }

    public function test_finished_match_can_be_disputed(): void
    {
        $series = $this->matchService->updateMatchPhase('MCH-001', MatchPhase::DISPUTED);
        $this->assertSame(MatchPhase::DISPUTED, $series->getPhase());
    }
}
