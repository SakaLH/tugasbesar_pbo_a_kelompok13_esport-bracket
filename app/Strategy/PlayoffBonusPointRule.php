<?php

namespace App\Strategy;

class PlayoffBonusPointRule implements StandingsPointRule
{
    public function getRuleName(): string
    {
        return 'PLAYOFF_BONUS';
    }

    public function computePoints(int $matchWins, int $matchLosses, int $roundDiff): int
    {
        // Menang 3 poin + bonus dari selisih ronde positif, seri 1 poin, kalah 0 poin
        if ($matchWins > $matchLosses) {
            return 3 + max(0, $roundDiff);
        }
        if ($matchWins === $matchLosses) {
            return 1;
        }

        return 0;
    }
}
