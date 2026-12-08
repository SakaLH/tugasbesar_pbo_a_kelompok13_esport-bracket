<?php

namespace App\Enums;

enum MatchPhase: string
{
    case SCHEDULED = 'SCHEDULED';
    case LIVE = 'LIVE';
    case DISPUTED = 'DISPUTED';
    case FINISHED = 'FINISHED';

    public function allowsScoreInput(): bool
    {
        return $this === self::LIVE;
    }

    public function requiresAdminReview(): bool
    {
        return $this === self::DISPUTED;
    }
}
