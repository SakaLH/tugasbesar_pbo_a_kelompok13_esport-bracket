<?php

namespace App\Exceptions;

use RuntimeException;

class MatchNotFoundException extends RuntimeException
{
    public function __construct(private readonly string $matchId)
    {
        parent::__construct("Pertandingan dengan ID '{$matchId}' tidak ditemukan");
    }

    public function getMatchId(): string
    {
        return $this->matchId;
    }
}
