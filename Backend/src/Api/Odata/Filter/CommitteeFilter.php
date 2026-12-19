<?php

declare(strict_types=1);

namespace App\Api\Odata\Filter;

use App\Dto\CommitteeDto;
use App\Enum\CommitteeField;
use App\Interface\FilterInterface;

/**
 * @implements FilterInterface<CommitteeDto>
 */
final class CommitteeFilter implements FilterInterface
{
    public function __construct(
        public readonly int $top = 250,
        public readonly string $orderDirection = 'asc',
        public readonly CommitteeField $orderBy = CommitteeField::Number,
        public readonly bool $includeDeleted = false,
        public readonly bool $withSkip = false,
        public readonly ?string $searchByName = null,
    ) {}

    public function endpoint(): string
    {
        return CommitteeField::Endpoint->value;
    }

    public function toQueryParams(): array
    {
        return new ODataQueryBuilder()
            ->top($this->top)
            ->orderBy($this->orderBy, $this->orderDirection)
            ->equalsString(CommitteeField::Abbreviation, $this->searchByName ?: null)
            ->build();
    }

    public function withSkip(): bool
    {
        return $this->withSkip;
    }

    public function dtoClass(): string
    {
        return CommitteeDto::class;
    }
}
