<?php

namespace App\Exceptions;

use App\Enums\MatchPhase;
use RuntimeException;

class MatchPhaseViolationException extends RuntimeException
{
    public function __construct(
        private readonly string $matchId,
        private readonly MatchPhase $currentPhase,
        private readonly string $attemptedAction,
    ) {
        parent::__construct(
            "Aksi '{$attemptedAction}' ditolak pada match '{$matchId}' karena fase saat ini adalah {$currentPhase->value}"
        );
    }

    public function getMatchId(): string
    {
        return $this->matchId;
    }

    public function getCurrentPhase(): MatchPhase
    {
        return $this->currentPhase;
    }

    public function getAttemptedAction(): string
    {
        return $this->attemptedAction;
    }
}
