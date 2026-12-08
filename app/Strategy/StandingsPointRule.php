<?php

namespace App\Strategy;

interface StandingsPointRule
{
    public function getRuleName(): string;

    public function computePoints(int $wins, int $losses, int $roundDiff): int;
}
