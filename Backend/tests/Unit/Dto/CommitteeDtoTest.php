<?php

declare(strict_types=1);

namespace App\Tests\Unit\Dto;

use App\Dto\CommitteeDto;
use PHPUnit\Framework\TestCase;

final class CommitteeDtoTest extends TestCase
{
    public function testNullAndMissingFieldsStayNull(): void
    {
        $dto = CommitteeDto::fromArray(['Id' => 'c-1', 'Afkorting' => null, 'DatumInactief' => null]);

        self::assertNull($dto->abbreviation);
        self::assertNull($dto->number);
        self::assertNull($dto->type);
        self::assertNull($dto->activeUntil);
        self::assertNull($dto->deleted);
    }
}
