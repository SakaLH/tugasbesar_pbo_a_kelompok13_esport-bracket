<?php

namespace App\Exceptions;

use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Http\JsonResponse;

/**
 * Padanan GlobalExceptionHandler (@RestControllerAdvice) di versi Spring Boot.
 * Didaftarkan dari bootstrap/app.php.
 */
class GlobalExceptionHandler
{
    public static function register(Exceptions $exceptions): void
    {
        $exceptions->render(fn (MatchNotFoundException $e) => self::buildErrorResponse(
            404,
            'MATCH_NOT_FOUND',
            $e->getMessage(),
            ['matchId' => $e->getMatchId()],
        ));

        $exceptions->render(fn (RosterIneligibleException $e) => self::buildErrorResponse(
            422,
            'ROSTER_INELIGIBLE',
            $e->getMessage(),
            [
                'participantId' => $e->getParticipantId(),
                'violationDetail' => $e->getViolationDetail(),
            ],
        ));

        $exceptions->render(fn (MatchPhaseViolationException $e) => self::buildErrorResponse(
            409,
            'MATCH_PHASE_VIOLATION',
            $e->getMessage(),
            [
                'matchId' => $e->getMatchId(),
                'currentPhase' => $e->getCurrentPhase()->value,
                'attemptedAction' => $e->getAttemptedAction(),
            ],
        ));
    }

    private static function buildErrorResponse(int $status, string $errorCode, string $message, array $details): JsonResponse
    {
        return response()->json([
            'timestamp' => now()->utc()->format('Y-m-d\TH:i:s.v\Z'),
            'status' => $status,
            'error' => $errorCode,
            'message' => $message,
            'details' => $details,
        ], $status);
    }
}
