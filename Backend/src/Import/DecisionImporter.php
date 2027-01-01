<?php

declare(strict_types=1);

namespace App\Import;

use App\Dto\DecisionDto;
use App\Interface\DtoInterface;
use App\Interface\ImporterInterface;
use App\Repository\DecisionRepository;
use App\Repository\GovermentCaseDecisionRepository;

final class DecisionImporter implements ImporterInterface
{
    private const DTOSTRING = DecisionDto::class;

    public function __construct(
        private readonly DecisionRepository $decisionRepository,
        private readonly GovermentCaseDecisionRepository $caseDecisionRepository,
    ) {}

    public function supports(string $dtoClass): bool
    {
        return $dtoClass === self::DTOSTRING;
    }

    public function import(DtoInterface $dto): void
    {
        if (!$dto instanceof DecisionDto) {
            throw new \InvalidArgumentException(sprintf('Expected %s, got %s', DecisionDto::class, $dto::class));
        }

        $this->decisionRepository->saveDtoAsEntity($dto);
        // The repository refuses a decision without an id.
        \assert($dto->id !== null);

        if ($dto->caseId !== null) {
            $this->caseDecisionRepository->link($dto->caseId, $dto->id);
        }

        // A case that is not synced yet gets the link when it arrives with its decisions.
        foreach ($dto->linkedCaseIds as $caseId) {
            $this->caseDecisionRepository->linkIfCaseExists($caseId, $dto->id);
        }
    }
}
