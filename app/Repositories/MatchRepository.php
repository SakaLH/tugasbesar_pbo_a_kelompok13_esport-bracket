<?php

namespace App\Repositories;

use App\Domain\MatchSeries;
use App\Domain\Participant;

interface MatchRepository
{
    /** @return Participant[] */
    public function findAllParticipants(): array;

    public function findParticipantById(string $participantId): ?Participant;

    public function saveParticipant(Participant $participant): Participant;

    /** @return MatchSeries[] */
    public function findAllMatches(): array;

    public function findMatchById(string $matchId): ?MatchSeries;

    public function saveMatch(MatchSeries $matchSeries): MatchSeries;
}
