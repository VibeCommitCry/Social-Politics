<?php

declare(strict_types=1);

namespace App\Service;

use App\Repository\FractionRepository;

class FractionService
{
    public function __construct(
        private readonly FractionRepository $fractionRepository
    ) {}

    /**
     * @return list<array{id: string, name: ?string, abbreviation: ?string, seats: ?int}>
     */
    public function getFractionsWithSeats(): array
    {
        return $this->fractionRepository->findActive();
    }

}
