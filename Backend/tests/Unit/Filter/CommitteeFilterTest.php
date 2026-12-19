<?php

declare(strict_types=1);

namespace App\Tests\Unit\Filter;

use App\Api\Odata\Filter\CommitteeFilter;
use PHPUnit\Framework\TestCase;

final class CommitteeFilterTest extends TestCase
{
    public function testAbbreviationIsQuotedAndEscaped(): void
    {
        $filter = (string) new CommitteeFilter(searchByName: "L'NV")->toQueryParams()['$filter'];

        self::assertStringContainsString("Afkorting eq 'L''NV'", $filter);
    }
}
