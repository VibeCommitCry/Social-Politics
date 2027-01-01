<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Fraction;
use App\Repository\FractionRepository;

class FractionService
{
    public function __construct(
        private readonly FractionRepository $fractionRepository,
        private readonly string $parliamentStart,
    ) {}

    /**
     * @return list<array{id: string, name: ?string, abbreviation: ?string, seats: ?int}>
     */
    public function getFractionsWithSeats(): array
    {
        return $this->fractionRepository->findActive();
    }

    /**
     * Renamed, merged and dissolved parties of the current parliament.
     *
     * @return list<array{id: string, name: ?string, abbreviation: ?string, seats: ?int, activeFrom: ?string, activeUntil: ?string}>
     */
    public function getEarlierFractions(): array
    {
        return array_map(
            $this->describe(...),
            $this->fractionRepository->findEndedSince(new \DateTimeImmutable($this->parliamentStart)),
        );
    }

    /**
     * @return array{id: string, name: ?string, abbreviation: ?string, seats: ?int, activeFrom: ?string, activeUntil: ?string}|null
     */
    public function getFraction(string $id): ?array
    {
        $fraction = $this->fractionRepository->find($id);

        if ($fraction === null || $fraction->isDeleted()) {
            return null;
        }

        return $this->describe($fraction);
    }

    /**
     * @return array{id: string, name: ?string, abbreviation: ?string, seats: ?int, activeFrom: ?string, activeUntil: ?string}
     */
    private function describe(Fraction $fraction): array
    {
        return [
            'id' => $fraction->getId(),
            'name' => $fraction->getNameNl(),
            'abbreviation' => $fraction->getAbbreviation(),
            'seats' => $fraction->getSeatCount(),
            'activeFrom' => $fraction->getActiveFrom()?->format('Y-m-d'),
            'activeUntil' => $fraction->getActiveUntil()?->format('Y-m-d'),
        ];
    }
}
