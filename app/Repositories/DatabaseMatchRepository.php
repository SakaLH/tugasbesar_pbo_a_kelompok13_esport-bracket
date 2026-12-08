<?php

namespace App\Repositories;

use App\Domain\EsportTeam;
use App\Domain\GameRound;
use App\Domain\MatchSeries;
use App\Domain\Participant;
use App\Domain\SoloPlayer;
use App\Enums\MatchPhase;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Repository berbasis database (SQLite secara default).
 * Berbeda dengan InMemoryMatchRepository di versi Spring Boot, data di sini tetap
 * tersimpan di antara request, karena PHP memulai proses baru di setiap request.
 */
class DatabaseMatchRepository implements MatchRepository
{
    public function findAllParticipants(): array
    {
        return DB::table('participants')
            ->orderBy('id')
            ->get()
            ->map(fn ($row) => $this->toParticipant($row))
            ->all();
    }

    public function findParticipantById(string $participantId): ?Participant
    {
        $row = DB::table('participants')->where('participant_id', $participantId)->first();

        return $row ? $this->toParticipant($row) : null;
    }

    public function saveParticipant(Participant $participant): Participant
    {
        $now = now();
        $row = [
            'participant_id' => $participant->getId(),
            'type' => $participant->getCategory(),
            'display_name' => $participant->getDisplayName(),
            'region' => $participant->getRegion(),
            'in_game_id' => null,
            'rank_tier' => null,
            'roster_size' => null,
            'captain_name' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ];

        if ($participant instanceof SoloPlayer) {
            $row['in_game_id'] = $participant->getInGameId();
            $row['rank_tier'] = $participant->getRankTier();
        } elseif ($participant instanceof EsportTeam) {
            $row['roster_size'] = $participant->getRosterSize();
            $row['captain_name'] = $participant->getCaptainName();
        } else {
            throw new InvalidArgumentException('Tipe peserta tidak dikenali: ' . $participant::class);
        }

        DB::table('participants')->upsert(
            [$row],
            ['participant_id'],
            ['type', 'display_name', 'region', 'in_game_id', 'rank_tier', 'roster_size', 'captain_name', 'updated_at']
        );

        return $participant;
    }

    public function findAllMatches(): array
    {
        $matchRows = DB::table('match_series')->orderBy('id')->get();

        return $this->hydrateMatches($matchRows->all());
    }

    public function findMatchById(string $matchId): ?MatchSeries
    {
        $row = DB::table('match_series')->where('match_id', $matchId)->first();
        if (!$row) {
            return null;
        }

        return $this->hydrateMatches([$row])[0] ?? null;
    }

    public function saveMatch(MatchSeries $matchSeries): MatchSeries
    {
        DB::transaction(function () use ($matchSeries) {
            $now = now();

            DB::table('match_series')->upsert(
                [[
                    'match_id' => $matchSeries->getMatchId(),
                    'tournament_stage' => $matchSeries->getTournamentStage(),
                    'best_of' => $matchSeries->getBestOf(),
                    'participant_a_id' => $matchSeries->getParticipantA()->getId(),
                    'participant_b_id' => $matchSeries->getParticipantB()->getId(),
                    'phase' => $matchSeries->getPhase()->value,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]],
                ['match_id'],
                ['tournament_stage', 'best_of', 'participant_a_id', 'participant_b_id', 'phase', 'updated_at']
            );

            $roundRows = [];
            foreach ($matchSeries->getRounds() as $round) {
                $roundRows[] = [
                    'match_id' => $matchSeries->getMatchId(),
                    'round_number' => $round->getRoundNumber(),
                    'participant_a_score' => $round->getParticipantAScore(),
                    'participant_b_score' => $round->getParticipantBScore(),
                    'duration_minutes' => $round->getDurationMinutes(),
                    'round_winner_id' => $round->getRoundWinnerId(),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            if ($roundRows !== []) {
                DB::table('game_rounds')->upsert(
                    $roundRows,
                    ['match_id', 'round_number'],
                    ['participant_a_score', 'participant_b_score', 'duration_minutes', 'round_winner_id', 'updated_at']
                );
            }
        });

        return $matchSeries;
    }

    /**
     * @param  object[]  $matchRows
     * @return MatchSeries[]
     */
    private function hydrateMatches(array $matchRows): array
    {
        if ($matchRows === []) {
            return [];
        }

        $matchIds = array_map(fn ($row) => $row->match_id, $matchRows);

        $participants = [];
        foreach (DB::table('participants')->get() as $row) {
            $participants[$row->participant_id] = $this->toParticipant($row);
        }

        $roundsByMatch = [];
        $roundRows = DB::table('game_rounds')
            ->whereIn('match_id', $matchIds)
            ->orderBy('round_number')
            ->get();
        foreach ($roundRows as $r) {
            $roundsByMatch[$r->match_id][] = new GameRound(
                (int) $r->round_number,
                (int) $r->participant_a_score,
                (int) $r->participant_b_score,
                (int) $r->duration_minutes,
                $r->round_winner_id,
            );
        }

        $result = [];
        foreach ($matchRows as $row) {
            $result[] = MatchSeries::reconstitute(
                $row->match_id,
                $row->tournament_stage,
                (int) $row->best_of,
                $participants[$row->participant_a_id],
                $participants[$row->participant_b_id],
                MatchPhase::from($row->phase),
                $roundsByMatch[$row->match_id] ?? [],
            );
        }

        return $result;
    }

    private function toParticipant(object $row): Participant
    {
        return match ($row->type) {
            'SOLO_1V1' => new SoloPlayer(
                $row->participant_id,
                $row->display_name,
                $row->region,
                $row->in_game_id,
                $row->rank_tier,
            ),
            'TEAM_5V5' => new EsportTeam(
                $row->participant_id,
                $row->display_name,
                $row->region,
                (int) $row->roster_size,
                $row->captain_name,
            ),
            default => throw new InvalidArgumentException('Tipe peserta tidak dikenali di database: ' . $row->type),
        };
    }
}
