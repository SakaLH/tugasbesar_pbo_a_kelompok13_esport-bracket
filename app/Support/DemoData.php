<?php

namespace App\Support;

use App\Domain\EsportTeam;
use App\Domain\MatchSeries;
use App\Domain\SoloPlayer;
use App\Enums\MatchPhase;
use App\Repositories\MatchRepository;

/**
 * Data dummy awal (sama dengan seedDummyData() di versi Spring Boot).
 */
class DemoData
{
    public static function populate(MatchRepository $repository): void
    {
        $teamAlpha = new EsportTeam('TM-01', 'Garuda Cyber', 'SEA', 5, 'Arif Nugroho');
        $teamBravo = new EsportTeam('TM-02', 'Nusantara Strikers', 'SEA', 6, 'Bima Sakti');
        $soloOne = new SoloPlayer('PL-01', 'Zaki Pratama', 'SEA', 'Zaki#ID01', 'Immortal');

        $repository->saveParticipant($teamAlpha);
        $repository->saveParticipant($teamBravo);
        $repository->saveParticipant($soloOne);

        // Match 1: sudah selesai dengan kemenangan telak 2-0
        $match1 = new MatchSeries('MCH-001', 'GROUP_A', 3, $teamAlpha, $teamBravo);
        $match1->setPhase(MatchPhase::LIVE);
        $match1->recordRound(13, 7, 38);
        $match1->recordRound(13, 9, 41);
        $repository->saveMatch($match1);

        // Match 2: sedang LIVE, siap menerima input skor ronde
        $match2 = new MatchSeries('MCH-002', 'GROUP_A', 3, $teamBravo, $teamAlpha);
        $match2->setPhase(MatchPhase::LIVE);
        $repository->saveMatch($match2);
    }
}
