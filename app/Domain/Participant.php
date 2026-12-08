<?php

namespace App\Domain;

use App\Exceptions\RosterIneligibleException;
use JsonSerializable;

abstract class Participant implements JsonSerializable
{
    protected function __construct(
        private readonly string $id,
        private readonly ?string $displayName,
        private readonly ?string $region,
    ) {
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getDisplayName(): ?string
    {
        return $this->displayName;
    }

    public function getRegion(): ?string
    {
        return $this->region;
    }

    abstract public function getCategory(): string;

    /**
     * @throws RosterIneligibleException
     */
    abstract public function validateRosterRule(): void;

    public function jsonSerialize(): array
    {
        return [
            'id' => $this->id,
            'displayName' => $this->displayName,
            'region' => $this->region,
            'category' => $this->getCategory(),
        ];
    }
}
