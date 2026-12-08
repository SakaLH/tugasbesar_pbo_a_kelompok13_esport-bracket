<?php

namespace App\Http\Controllers;

use App\Enums\MatchPhase;
use App\Services\MatchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TournamentController extends Controller
{
    public function __construct(private readonly MatchService $matchService)
    {
    }

    // GET /api/tournament/participants
    public function participants(): JsonResponse
    {
        return response()->json($this->matchService->getAllParticipants());
    }

    // POST /api/tournament/participants/solo
    public function registerSolo(Request $request): JsonResponse
    {
        // Validasi di sini hanya memeriksa tipe data; aturan bisnis (field wajib diisi, dsb.)
        // ditangani oleh Participant::validateRosterRule() -> RosterIneligibleException (422).
        $data = $request->validate([
            'displayName' => ['nullable', 'string'],
            'region' => ['nullable', 'string'],
            'inGameId' => ['nullable', 'string'],
            'rankTier' => ['nullable', 'string'],
        ]);

        $created = $this->matchService->registerSoloPlayer(
            $data['displayName'] ?? null,
            $data['region'] ?? null,
            $data['inGameId'] ?? null,
            $data['rankTier'] ?? null,
        );

        return response()->json($created, 201);
    }

    // POST /api/tournament/participants/team
    public function registerTeam(Request $request): JsonResponse
    {
        $data = $request->validate([
            'displayName' => ['nullable', 'string'],
            'region' => ['nullable', 'string'],
            'rosterSize' => ['nullable', 'integer'],
            'captainName' => ['nullable', 'string'],
        ]);

        $created = $this->matchService->registerEsportTeam(
            $data['displayName'] ?? null,
            $data['region'] ?? null,
            (int) ($data['rosterSize'] ?? 0),
            $data['captainName'] ?? null,
        );

        return response()->json($created, 201);
    }

    // GET /api/tournament/matches
    public function matches(): JsonResponse
    {
        return response()->json($this->matchService->getAllMatches());
    }

    // GET /api/tournament/matches/{matchId}
    public function showMatch(string $matchId): JsonResponse
    {
        return response()->json($this->matchService->getMatchById($matchId));
    }

    // POST /api/tournament/matches
    public function scheduleMatch(Request $request): JsonResponse
    {
        $data = $request->validate([
            'tournamentStage' => ['required', 'string'],
            'bestOf' => ['required', 'integer', 'min:1'],
            'participantAId' => ['required', 'string'],
            'participantBId' => ['required', 'string'],
        ]);

        $created = $this->matchService->scheduleMatch(
            $data['tournamentStage'],
            (int) $data['bestOf'],
            $data['participantAId'],
            $data['participantBId'],
        );

        return response()->json($created, 201);
    }

    // PATCH /api/tournament/matches/{matchId}/phase
    public function updatePhase(Request $request, string $matchId): JsonResponse
    {
        $data = $request->validate([
            'phase' => ['required', Rule::enum(MatchPhase::class)],
        ]);

        $updated = $this->matchService->updateMatchPhase($matchId, MatchPhase::from($data['phase']));

        return response()->json($updated);
    }

    // POST /api/tournament/matches/{matchId}/rounds
    public function recordRound(Request $request, string $matchId): JsonResponse
    {
        $data = $request->validate([
            'participantAScore' => ['required', 'integer', 'min:0'],
            'participantBScore' => ['required', 'integer', 'min:0'],
            'durationMinutes' => ['required', 'integer', 'min:0'],
        ]);

        $round = $this->matchService->recordRoundResult(
            $matchId,
            (int) $data['participantAScore'],
            (int) $data['participantBScore'],
            (int) $data['durationMinutes'],
        );

        return response()->json($round, 201);
    }

    // GET /api/tournament/standings?rule=GROUP_STAGE
    public function standings(Request $request): JsonResponse
    {
        $rule = $request->query('rule');
        if (!is_string($rule) || $rule === '') {
            $rule = 'GROUP_STAGE';
        }

        return response()->json($this->matchService->getStandings($rule));
    }
}
