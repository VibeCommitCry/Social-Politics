<?php

declare(strict_types=1);

namespace App\Import;

use App\Dto\CommitteeDto;
use App\Interface\DtoInterface;
use App\Interface\ImporterInterface;
use App\Repository\CommitteeRepository;

class CommitteeImporter implements ImporterInterface
{
    private const DTOSTRING = CommitteeDto::class;

    public function __construct(
        private readonly CommitteeRepository $committeeRepository,
    ) {}


    public function supports(string $dtoClass): bool
    {
        return self::DTOSTRING == $dtoClass;
    }
    public function import(DtoInterface $dto): void
    {
        $this->committeeRepository->saveDtoAsEntity($dto);
    }
}
