<?php

namespace App\Repositories;

use App\Domain\MatchSeries;
use App\Domain\Participant;
use App\Support\DemoData;

/**
 * Repository berbasis memori (data hilang saat proses berakhir).
 * Dipakai untuk unit test; aplikasi sebenarnya memakai DatabaseMatchRepository.
 */
class InMemoryMatchRepository implements MatchRepository
{
    /** @var array<string, Participant> */
    private array $participants = [];

    /** @var array<string, MatchSeries> */
    private array $matches = [];

    public function __construct(bool $seedDemoData = true)
    {
        if ($seedDemoData) {
            DemoData::populate($this);
        }
    }

    public function findAllParticipants(): array
    {
        return array_values($this->participants);
    }

    public function findParticipantById(string $participantId): ?Participant
    {
        return $this->participants[$participantId] ?? null;
    }

    public function saveParticipant(Participant $participant): Participant
    {
        $this->participants[$participant->getId()] = $participant;

        return $participant;
    }

    public function findAllMatches(): array
    {
        return array_values($this->matches);
    }

    public function findMatchById(string $matchId): ?MatchSeries
    {
        return $this->matches[$matchId] ?? null;
    }

    public function saveMatch(MatchSeries $matchSeries): MatchSeries
    {
        $this->matches[$matchSeries->getMatchId()] = $matchSeries;

        return $matchSeries;
    }
}
