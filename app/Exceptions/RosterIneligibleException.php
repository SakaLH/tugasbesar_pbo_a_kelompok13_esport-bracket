<?php

namespace App\Exceptions;

use RuntimeException;

class RosterIneligibleException extends RuntimeException
{
    public function __construct(
        private readonly string $participantId,
        private readonly string $violationDetail,
    ) {
        parent::__construct("Peserta '{$participantId}' tidak memenuhi syarat roster: {$violationDetail}");
    }

    public function getParticipantId(): string
    {
        return $this->participantId;
    }

    public function getViolationDetail(): string
    {
        return $this->violationDetail;
    }
}
