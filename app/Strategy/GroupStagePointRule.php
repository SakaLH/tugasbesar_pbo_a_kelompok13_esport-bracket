<?php

namespace App\Strategy;

class GroupStagePointRule implements StandingsPointRule
{
    public function getRuleName(): string
    {
        return 'GROUP_STAGE';
    }

    public function computePoints(int $matchWins, int $matchLosses, int $roundDiff): int
    {
        // Rumus poin babak grup: menang 3 poin, seri 1 poin, kalah 0 poin
        if ($matchWins > $matchLosses) {
            return 3;
        }
        if ($matchWins === $matchLosses) {
            return 1;
        }

        return 0;
    }
}
