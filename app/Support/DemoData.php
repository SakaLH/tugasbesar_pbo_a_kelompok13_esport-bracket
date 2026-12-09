<?php

namespace App\Support;

use App\Domain\EsportTeam;
use App\Domain\MatchSeries;
use App\Domain\SoloPlayer;
use App\Enums\MatchPhase;
use App\Repositories\MatchRepository;

/**
 * Data dummy awal: 30 baris per tabel.
 *
 *  - participants : 30 (15 tim TM-01..TM-15 + 15 solo PL-01..PL-15)
 *  - match_series : 30 (MCH-001..MCH-030)
 *  - game_rounds  : 30 (15 match FINISHED x 2 ronde)
 *
 * Dipakai oleh: InMemoryMatchRepository, EsportSeeder (db:seed), dan test.
 * TM-01, TM-02, PL-01, MCH-001 dan MCH-002 dipertahankan seperti data awal
 * karena dipakai oleh test.
 */
class DemoData
{
    private const TEAM_NAMES = [
        'Garuda Cyber', 'Nusantara Strikers', 'Komodo Esports', 'Borneo Wolves', 'Jakarta Phoenix',
        'Bali Thunder', 'Sumatra Tigers', 'Java Titans', 'Celebes Hawks', 'Papua Raiders',
        'Bandung Blaze', 'Surabaya Storm', 'Medan Vipers', 'Makassar Kings', 'Yogya Legends',
    ];

    private const CAPTAINS = [
        'Arif Nugroho', 'Bima Sakti', 'Cahyo Wibowo', 'Dimas Prakoso', 'Eko Saputra',
        'Fajar Ramadhan', 'Galih Pratama', 'Hendra Wijaya', 'Irfan Hakim', 'Joko Santoso',
        'Krisna Adi', 'Lutfi Hidayat', 'Mario Tanjung', 'Naufal Rizky', 'Oka Mahendra',
    ];

    private const SOLO_NAMES = [
        'Zaki Pratama', 'Yoga Permana', 'Xavier Putra', 'Wahyu Hidayat', 'Vino Anggara',
        'Umar Faruq', 'Taufik Hidayah', 'Surya Dharma', 'Rangga Aditya', 'Putra Mahesa',
        'Dian Kusuma', 'Reza Maulana', 'Andi Firmansyah', 'Bagas Saputra', 'Citra Lestari',
    ];

    private const RANKS = ['Immortal', 'Iron', 'Bronze', 'Silver', 'Gold', 'Platinum', 'Diamond', 'Ascendant', 'Radiant'];

    private const REGIONS = ['SEA', 'SEA', 'APAC', 'SEA', 'APAC'];

    private const STAGES = ['GROUP_A', 'GROUP_B', 'QUARTER_FINAL', 'SEMI_FINAL', 'GRAND_FINAL'];

    public static function populate(MatchRepository $repository): void
    {
        // ===== 1. PARTICIPANTS (30) =====
        // Urutan simpan: TM-01, TM-02, PL-01 lebih dulu (dipakai test), lalu sisanya.
        $teams = [];
        $solos = [];

        for ($i = 1; $i <= 15; $i++) {
            $teams[$i] = new EsportTeam(
                sprintf('TM-%02d', $i),
                self::TEAM_NAMES[$i - 1],
                $i <= 2 ? 'SEA' : self::REGIONS[$i % 5],
                $i <= 2 ? 4 + $i : 5 + ($i % 3), // TM-01 = 5, TM-02 = 6
                self::CAPTAINS[$i - 1],
            );
            $solos[$i] = new SoloPlayer(
                sprintf('PL-%02d', $i),
                self::SOLO_NAMES[$i - 1],
                $i === 1 ? 'SEA' : self::REGIONS[$i % 5],
                explode(' ', self::SOLO_NAMES[$i - 1])[0] . sprintf('#ID%02d', $i),
                self::RANKS[($i - 1) % count(self::RANKS)], // PL-01 = Immortal
            );
        }

        $repository->saveParticipant($teams[1]);
        $repository->saveParticipant($teams[2]);
        $repository->saveParticipant($solos[1]);
        for ($i = 3; $i <= 15; $i++) {
            $repository->saveParticipant($teams[$i]);
        }
        for ($i = 2; $i <= 15; $i++) {
            $repository->saveParticipant($solos[$i]);
        }

        // ===== 2. MATCH_SERIES (30) + 3. GAME_ROUNDS (30) =====

        // MCH-001: selesai 2-0 untuk TM-01 (2 ronde)
        $match1 = new MatchSeries('MCH-001', 'GROUP_A', 3, $teams[1], $teams[2]);
        $match1->setPhase(MatchPhase::LIVE);
        $match1->recordRound(13, 7, 38);
        $match1->recordRound(13, 9, 41);
        $repository->saveMatch($match1);

        // MCH-002: LIVE, siap menerima input skor ronde (dipakai test)
        $match2 = new MatchSeries('MCH-002', 'GROUP_A', 3, $teams[2], $teams[1]);
        $match2->setPhase(MatchPhase::LIVE);
        $repository->saveMatch($match2);

        // MCH-003..MCH-016 (14 match): FINISHED 2-0 -> 14 x 2 = 28 ronde
        // MCH-017..MCH-030 (14 match): belum selesai, tanpa ronde
        // Tiap blok 14 match: 7 antar tim (TM-03..TM-15), 7 antar solo (PL-01..PL-15).
        $otherPhases = [MatchPhase::SCHEDULED, MatchPhase::LIVE, MatchPhase::DISPUTED];

        for ($n = 3; $n <= 30; $n++) {
            $finished = $n <= 16;
            $k = $finished ? $n - 3 : $n - 17; // 0..13
            $isTeamMatch = $k < 7;
            $j = $isTeamMatch ? $k : $k - 7;   // 0..6

            if ($isTeamMatch) {
                $a = $teams[3 + ($j + ($finished ? 0 : 6)) % 13];
                $b = $teams[3 + ($j + ($finished ? 1 : 7)) % 13];
            } else {
                $a = $solos[1 + ($j + ($finished ? 0 : 7)) % 15];
                $b = $solos[1 + ($j + ($finished ? 1 : 8)) % 15];
            }

            $match = new MatchSeries(
                sprintf('MCH-%03d', $n),
                self::STAGES[$n % count(self::STAGES)],
                3,
                $a,
                $b,
            );

            if ($finished) {
                $match->setPhase(MatchPhase::LIVE);
                // Bergantian: A atau B yang menang 2-0
                if ($n % 2 === 0) {
                    $match->recordRound(13, 5 + ($n % 8), 30 + ($n % 15));
                    $match->recordRound(13, 6 + ($n % 7), 32 + ($n % 17));
                } else {
                    $match->recordRound(5 + ($n % 8), 13, 30 + ($n % 15));
                    $match->recordRound(6 + ($n % 7), 13, 32 + ($n % 17));
                }
            } else {
                $match->setPhase($otherPhases[$n % 3]);
            }

            $repository->saveMatch($match);
        }
    }
}
