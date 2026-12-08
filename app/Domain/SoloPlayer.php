<?php

namespace App\Domain;

use App\Exceptions\RosterIneligibleException;

class SoloPlayer extends Participant
{
    public function __construct(
        string $id,
        ?string $displayName,
        ?string $region,
        private readonly ?string $inGameId,
        private readonly ?string $rankTier,
    ) {
        parent::__construct($id, $displayName, $region);
    }

    public function getInGameId(): ?string
    {
        return $this->inGameId;
    }

    public function getRankTier(): ?string
    {
        return $this->rankTier;
    }

    public function getCategory(): string
    {
        return 'SOLO_1V1';
    }

    public function validateRosterRule(): void
    {
        if ($this->isBlank($this->getDisplayName())) {
            throw new RosterIneligibleException($this->getId(), 'Nama pemain solo wajib diisi');
        }
        if ($this->isBlank($this->inGameId)) {
            throw new RosterIneligibleException($this->getId(), 'In-Game ID wajib terdaftar untuk kategori 1v1');
        }
        if ($this->isBlank($this->getRegion())) {
            throw new RosterIneligibleException($this->getId(), 'Region server pemain tidak boleh kosong');
        }
    }

    public function jsonSerialize(): array
    {
        return parent::jsonSerialize() + [
            'inGameId' => $this->inGameId,
            'rankTier' => $this->rankTier,
        ];
    }

    private function isBlank(?string $value): bool
    {
        return $value === null || trim($value) === '';
    }
}
