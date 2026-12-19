<?php

declare(strict_types=1);

namespace App\Dto;

use App\Enum\CommitteeField;
use App\Interface\DtoInterface;
use DateTimeImmutable;

final class CommitteeDto implements DtoInterface
{
    use ReadsOdataValues;

    public function __construct(
        public readonly ?string $id = null,
        public readonly ?int $number = null,
        public readonly ?string $abbreviation = null,
        public readonly ?string $nameNL = null,
        public readonly ?string $nameEN = null,
        public readonly ?string $type = null,
        public readonly ?DateTimeImmutable $activeFrom = null,
        public readonly ?DateTimeImmutable $activeUntil = null,
        public readonly ?DateTimeImmutable $modifiedOn = null,
        public readonly ?DateTimeImmutable $apiModifiedOn = null,
        public readonly ?bool $deleted = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            id: self::toString($data[CommitteeField::Id->value] ?? null),
            number: self::toInt($data[CommitteeField::Number->value] ?? null),
            abbreviation: self::toString($data[CommitteeField::Abbreviation->value] ?? null),
            nameNL: self::toString($data[CommitteeField::DutchName->value] ?? null),
            nameEN: self::toString($data[CommitteeField::EnglishName->value] ?? null),
            type: self::toString($data[CommitteeField::Type->value] ?? null),
            activeFrom: self::toDate($data[CommitteeField::ActiveFrom->value] ?? null),
            activeUntil: self::toDate($data[CommitteeField::ActiveUntil->value] ?? null),
            modifiedOn: self::toDate($data[CommitteeField::ModifiedAt->value] ?? null),
            apiModifiedOn: self::toDate($data[CommitteeField::ApiModifiedAt->value] ?? null),
            deleted: self::toBool($data[CommitteeField::Deleted->value] ?? null),
        );
    }
}
