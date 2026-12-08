<?php

namespace App\Domain;

use JsonSerializable;

/**
 * Satu ronde dalam sebuah MatchSeries (relasi Composition).
 *
 * Catatan: PHP tidak punya modifier "package-private" seperti Java. Konstruktor ini
 * seharusnya hanya dipanggil oleh MatchSeries (saat recordRound) dan oleh repository
 * (saat memuat ulang data dari database).
 */
class GameRound implements JsonSerializable
{
    public function __construct(
        private readonly int $roundNumber,
        private readonly int $participantAScore,
        private readonly int $participantBScore,
        private readonly int $durationMinutes,
        private readonly ?string $roundWinnerId,
    ) {
    }

    public function getRoundNumber(): int
    {
        return $this->roundNumber;
    }

    public function getParticipantAScore(): int
    {
        return $this->participantAScore;
    }

    public function getParticipantBScore(): int
    {
        return $this->participantBScore;
    }

    public function getDurationMinutes(): int
    {
        return $this->durationMinutes;
    }

    public function getRoundWinnerId(): ?string
    {
        return $this->roundWinnerId;
    }

    public function jsonSerialize(): array
    {
        return [
            'roundNumber' => $this->roundNumber,
            'participantAScore' => $this->participantAScore,
            'participantBScore' => $this->participantBScore,
            'durationMinutes' => $this->durationMinutes,
            'roundWinnerId' => $this->roundWinnerId,
        ];
    }
}
