<?php

namespace Wexample\SymfonyRemoteRne\Class;

use DateTimeImmutable;
use Wexample\SymfonyRemoteRne\Helper\RneNameHelper;

/**
 * A mayor as the register holds them: the commune, then who they are — their
 * names as written there, the family name in capitals —, then since when.
 *
 * The register gives no identifier: who they are is their names and their
 * birth date together (getIdentity()), the same from one file to the next.
 */
final readonly class Mayor
{
    public function __construct(
        public string $communeCode,
        public string $communeName,
        public string $departmentCode,
        public string $departmentName,
        public string $familyName,
        public string $givenName,
        public ?string $sex,
        public DateTimeImmutable $birthDate,
        public ?DateTimeImmutable $mandateStart,
        public ?DateTimeImmutable $functionStart,
    ) {
    }

    /**
     * `DUPRÉ-MARTIN|Camille|1970-01-15`: none two people of the register share.
     */
    public function getIdentity(): string
    {
        return $this->familyName.'|'.$this->givenName.'|'.$this->birthDate->format('Y-m-d');
    }

    /**
     * « Camille Dupré-Martin »: as a page reads it.
     */
    public function getDisplayName(): string
    {
        return $this->givenName.' '.RneNameHelper::capitalize($this->familyName);
    }

    /**
     * « Maire d'Ajaccio », « Maire du Havre ».
     */
    public function getTitle(): string
    {
        return 'Maire '.RneNameHelper::of($this->communeName);
    }
}
