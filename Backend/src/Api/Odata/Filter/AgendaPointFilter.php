<?php

declare(strict_types=1);

namespace App\Api\Odata\Filter;

use App\Dto\AgendaPointDto;
use App\Enum\ActivityField;
use App\Enum\AgendaPointField;
use App\Interface\FilterInterface;

/**
 * @implements FilterInterface<AgendaPointDto>
 */
final class AgendaPointFilter implements FilterInterface
{
    public function __construct(
        public readonly int $top = 250,
        public readonly bool $includeDeleted = false,
        public readonly bool $withSkip = false,
        public readonly ?string $room = null,
        /** @var string[] */
        private readonly array $ids = [],
        private readonly ?\DateTimeImmutable $activitySince = null,
        private readonly ?\DateTimeImmutable $modifiedSince = null,
        private readonly ?int $skip = null,
        private readonly bool $oldestChangeFirst = false,
    ) {}

    public function endpoint(): string
    {
        return AgendaPointField::Endpoint->value;
    }

    public function toQueryParams(): array
    {
        return new ODataQueryBuilder()
            ->top($this->top)
            ->skip($this->skip)
            ->orderByAsc($this->oldestChangeFirst ? AgendaPointField::ModifiedOn : AgendaPointField::Id)
            ->onOrAfterVia([AgendaPointField::Activity, ActivityField::Date], $this->activitySince)
            ->onOrAfter(AgendaPointField::ModifiedOn, $this->modifiedSince)
            ->equalsBool(AgendaPointField::Deleted, $this->includeDeleted ? null : false)
            ->equalsStringVia(AgendaPointField::Activity, ActivityField::Room, $this->room)
            ->inGuids(AgendaPointField::Id, $this->ids)
            ->build();
    }

    public function withSkip(): bool
    {
        return $this->withSkip;
    }

    public function dtoClass(): string
    {
        return AgendaPointDto::class;
    }
}
