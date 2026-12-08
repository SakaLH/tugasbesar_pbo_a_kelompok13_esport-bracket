<?php

namespace App\Domain;

use App\Enums\MatchPhase;
use App\Exceptions\MatchPhaseViolationException;
use JsonSerializable;

class MatchSeries implements JsonSerializable
{
    /** @var GameRound[] */
    private array $rounds = [];

    private MatchPhase $phase;

    public function __construct(
        private readonly string $matchId,
        private readonly string $tournamentStage,
        private readonly int $bestOf,
        private readonly Participant $participantA,
        private readonly Participant $participantB,
    ) {
        $this->phase = MatchPhase::SCHEDULED;
    }

    /**
     * Membangun ulang MatchSeries dari data tersimpan (tanpa melewati aturan recordRound).
     *
     * @param GameRound[] $rounds
     */
    public static function reconstitute(
        string $matchId,
        string $tournamentStage,
        int $bestOf,
        Participant $participantA,
        Participant $participantB,
        MatchPhase $phase,
        array $rounds,
    ): self {
        $series = new self($matchId, $tournamentStage, $bestOf, $participantA, $participantB);
        $series->phase = $phase;
        $series->rounds = array_values($rounds);

        return $series;
    }

    public function recordRound(int $participantAScore, int $participantBScore, int $durationMinutes): GameRound
    {
        if (!$this->phase->allowsScoreInput()) {
            throw new MatchPhaseViolationException($this->matchId, $this->phase, 'RECORD_ROUND_SCORE');
        }

        $roundWinnerId = null;
        if ($participantAScore > $participantBScore) {
            $roundWinnerId = $this->participantA->getId();
        } elseif ($participantBScore > $participantAScore) {
            $roundWinnerId = $this->participantB->getId();
        }

        $nextRoundNumber = count($this->rounds) + 1;
        $round = new GameRound($nextRoundNumber, $participantAScore, $participantBScore, $durationMinutes, $roundWinnerId);
        $this->rounds[] = $round;

        $requiredWinsToClinch = intdiv($this->bestOf, 2) + 1;
        if (
            $this->getParticipantAWins() >= $requiredWinsToClinch
            || $this->getParticipantBWins() >= $requiredWinsToClinch
            || count($this->rounds) >= $this->bestOf
        ) {
            $this->phase = MatchPhase::FINISHED;
        }

        return $round;
    }

    public function getParticipantAWins(): int
    {
        return $this->countWinsOf($this->participantA);
    }

    public function getParticipantBWins(): int
    {
        return $this->countWinsOf($this->participantB);
    }

    public function getSeriesWinnerId(): ?string
    {
        if ($this->phase !== MatchPhase::FINISHED) {
            return null;
        }
        $winsA = $this->getParticipantAWins();
        $winsB = $this->getParticipantBWins();
        if ($winsA > $winsB) {
            return $this->participantA->getId();
        }
        if ($winsB > $winsA) {
            return $this->participantB->getId();
        }

        return 'DRAW';
    }

    public function getMatchId(): string
    {
        return $this->matchId;
    }

    public function getTournamentStage(): string
    {
        return $this->tournamentStage;
    }

    public function getBestOf(): int
    {
        return $this->bestOf;
    }

    public function getParticipantA(): Participant
    {
        return $this->participantA;
    }

    public function getParticipantB(): Participant
    {
        return $this->participantB;
    }

    /**
     * @return GameRound[]
     */
    public function getRounds(): array
    {
        return $this->rounds;
    }

    public function getPhase(): MatchPhase
    {
        return $this->phase;
    }

    public function setPhase(MatchPhase $phase): void
    {
        $this->phase = $phase;
    }

    public function jsonSerialize(): array
    {
        return [
            'matchId' => $this->matchId,
            'tournamentStage' => $this->tournamentStage,
            'bestOf' => $this->bestOf,
            'participantA' => $this->participantA,
            'participantB' => $this->participantB,
            'rounds' => $this->rounds,
            'phase' => $this->phase,
            'participantAWins' => $this->getParticipantAWins(),
            'participantBWins' => $this->getParticipantBWins(),
            'seriesWinnerId' => $this->getSeriesWinnerId(),
        ];
    }

    private function countWinsOf(Participant $participant): int
    {
        $wins = 0;
        foreach ($this->rounds as $round) {
            if ($round->getRoundWinnerId() === $participant->getId()) {
                $wins++;
            }
        }

        return $wins;
    }
}
