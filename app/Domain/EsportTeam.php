<?php

namespace App\Domain;

use App\Exceptions\RosterIneligibleException;

class EsportTeam extends Participant
{
    private const MIN_ROSTER_SIZE = 5;

    public function __construct(
        string $id,
        ?string $displayName,
        ?string $region,
        private readonly int $rosterSize,
        private readonly ?string $captainName,
    ) {
        parent::__construct($id, $displayName, $region);
    }

    public function getRosterSize(): int
    {
        return $this->rosterSize;
    }

    public function getCaptainName(): ?string
    {
        return $this->captainName;
    }

    public function getCategory(): string
    {
        return 'TEAM_5V5';
    }

    public function validateRosterRule(): void
    {
        if ($this->rosterSize < self::MIN_ROSTER_SIZE) {
            throw new RosterIneligibleException(
                $this->getId(),
                'Jumlah roster tim minimal ' . self::MIN_ROSTER_SIZE . ' pemain (terdaftar: ' . $this->rosterSize . ')'
            );
        }
        if ($this->captainName === null || trim($this->captainName) === '') {
            throw new RosterIneligibleException($this->getId(), 'Nama kapten tim wajib ditentukan');
        }
    }

    public function jsonSerialize(): array
    {
        return parent::jsonSerialize() + [
            'rosterSize' => $this->rosterSize,
            'captainName' => $this->captainName,
        ];
    }
}
