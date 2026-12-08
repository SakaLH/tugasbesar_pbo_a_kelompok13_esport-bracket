<?php

namespace App\Services;

use App\Domain\EsportTeam;
use App\Domain\GameRound;
use App\Domain\MatchSeries;
use App\Domain\Participant;
use App\Domain\SoloPlayer;
use App\Enums\MatchPhase;
use App\Exceptions\MatchNotFoundException;
use App\Exceptions\MatchPhaseViolationException;
use App\Exceptions\RosterIneligibleException;
use App\Repositories\MatchRepository;
use App\Strategy\StandingsPointRule;

class MatchService
{
    /** @var array<string, StandingsPointRule> */
    private array $pointRules = [];

    /**
     * @param iterable<StandingsPointRule> $rules
     */
    public function __construct(
        private readonly MatchRepository $matchRepository,
        iterable $rules,
    ) {
        foreach ($rules as $rule) {
            $this->pointRules[strtoupper($rule->getRuleName())] = $rule;
        }
    }

    /** @return Participant[] */
    public function getAllParticipants(): array
    {
        return $this->matchRepository->findAllParticipants();
    }

    public function registerSoloPlayer(?string $displayName, ?string $region, ?string $inGameId, ?string $rankTier): SoloPlayer
    {
        $id = 'PL-' . $this->shortId();
        $player = new SoloPlayer($id, $displayName, $region, $inGameId, $rankTier);
        $player->validateRosterRule();
        $this->matchRepository->saveParticipant($player);

        return $player;
    }

    public function registerEsportTeam(?string $displayName, ?string $region, int $rosterSize, ?string $captainName): EsportTeam
    {
        $id = 'TM-' . $this->shortId();
        $team = new EsportTeam($id, $displayName, $region, $rosterSize, $captainName);
        $team->validateRosterRule();
        $this->matchRepository->saveParticipant($team);

        return $team;
    }

    /** @return MatchSeries[] */
    public function getAllMatches(): array
    {
        return $this->matchRepository->findAllMatches();
    }

    public function getMatchById(string $matchId): MatchSeries
    {
        return $this->matchRepository->findMatchById($matchId)
            ?? throw new MatchNotFoundException($matchId);
    }

    public function scheduleMatch(string $tournamentStage, int $bestOf, string $participantAId, string $participantBId): MatchSeries
    {
        $participantA = $this->matchRepository->findParticipantById($participantAId)
            ?? throw new RosterIneligibleException($participantAId, 'Peserta A belum terdaftar');
        $participantB = $this->matchRepository->findParticipantById($participantBId)
            ?? throw new RosterIneligibleException($participantBId, 'Peserta B belum terdaftar');

        if ($participantA->getId() === $participantB->getId()) {
            throw new RosterIneligibleException($participantAId, 'Peserta tidak boleh bertanding melawan dirinya sendiri');
        }

        $participantA->validateRosterRule();
        $participantB->validateRosterRule();

        $matchId = 'MCH-' . $this->shortId();
        $series = new MatchSeries($matchId, $tournamentStage, $bestOf, $participantA, $participantB);

        return $this->matchRepository->saveMatch($series);
    }

    public function updateMatchPhase(string $matchId, MatchPhase $targetPhase): MatchSeries
    {
        $series = $this->getMatchById($matchId);
        if ($series->getPhase() === MatchPhase::FINISHED && $targetPhase !== MatchPhase::DISPUTED) {
            throw new MatchPhaseViolationException($matchId, $series->getPhase(), 'CHANGE_PHASE_TO_' . $targetPhase->value);
        }
        $series->setPhase($targetPhase);

        return $this->matchRepository->saveMatch($series);
    }

    public function recordRoundResult(string $matchId, int $participantAScore, int $participantBScore, int $durationMinutes): GameRound
    {
        $series = $this->getMatchById($matchId);
        $recorded = $series->recordRound($participantAScore, $participantBScore, $durationMinutes);
        $this->matchRepository->saveMatch($series);

        return $recorded;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getStandings(?string $ruleName): array
    {
        $rule = $this->pointRules[strtoupper($ruleName ?? 'GROUP_STAGE')] ?? $this->pointRules['GROUP_STAGE'];

        // [0]=matchWins, [1]=matchLosses, [2]=roundDiff, [3]=totalPoints
        $stats = [];
        $names = [];
        foreach ($this->matchRepository->findAllParticipants() as $p) {
            $stats[$p->getId()] = [0, 0, 0, 0];
            $names[$p->getId()] = $p->getDisplayName();
        }

        foreach ($this->matchRepository->findAllMatches() as $match) {
            if ($match->getPhase() !== MatchPhase::FINISHED) {
                continue;
            }
            $idA = $match->getParticipantA()->getId();
            $idB = $match->getParticipantB()->getId();
            $stats[$idA] ??= [0, 0, 0, 0];
            $stats[$idB] ??= [0, 0, 0, 0];
            $names[$idA] ??= $match->getParticipantA()->getDisplayName();
            $names[$idB] ??= $match->getParticipantB()->getDisplayName();

            $roundsA = $match->getParticipantAWins();
            $roundsB = $match->getParticipantBWins();
            $diffA = $roundsA - $roundsB;
            $diffB = $roundsB - $roundsA;

            $stats[$idA][2] += $diffA;
            $stats[$idB][2] += $diffB;

            if ($roundsA > $roundsB) {
                $stats[$idA][0] += 1;
                $stats[$idB][1] += 1;
                $stats[$idA][3] += $rule->computePoints(1, 0, $diffA);
                $stats[$idB][3] += $rule->computePoints(0, 1, $diffB);
            } elseif ($roundsB > $roundsA) {
                $stats[$idB][0] += 1;
                $stats[$idA][1] += 1;
                $stats[$idB][3] += $rule->computePoints(1, 0, $diffB);
                $stats[$idA][3] += $rule->computePoints(0, 1, $diffA);
            } else {
                $stats[$idA][3] += $rule->computePoints(0, 0, 0);
                $stats[$idB][3] += $rule->computePoints(0, 0, 0);
            }
        }

        $rows = [];
        foreach ($stats as $pid => $s) {
            $rows[] = [
                'participantId' => (string) $pid,
                'displayName' => $names[$pid] ?? (string) $pid,
                'matchWins' => $s[0],
                'matchLosses' => $s[1],
                'roundDiff' => $s[2],
                'points' => $s[3],
                'appliedRule' => $rule->getRuleName(),
            ];
        }

        return $rows;
    }

    private function shortId(): string
    {
        return strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
    }
}
