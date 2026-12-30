<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\Fraction;
use App\Tests\Support\ApiTestCase;
use Doctrine\ORM\EntityManagerInterface;

final class FractionOverviewTest extends ApiTestCase
{
    private const BIG = 'f0000000-0000-4000-8000-000000000001';
    private const SMALL = 'f0000000-0000-4000-8000-000000000002';

    /**
     * @param array<string, mixed> $overrides
     *
     * @return array<string, mixed>
     */
    private static function fraction(string $id, string $abbreviation, ?int $seats, array $overrides = []): array
    {
        return array_merge([
            'Id' => $id,
            'Afkorting' => $abbreviation,
            'NaamNL' => 'Fractie ' . $abbreviation,
            'AantalZetels' => $seats,
            'DatumActief' => '2025-11-12T00:00:00+01:00',
            'DatumInactief' => null,
            'Verwijderd' => false,
        ], $overrides);
    }

    public function testListsSyncedPartiesWithNameAbbreviationAndSeatsOrderedBySeats(): void
    {
        $this->sync(['Fractie' => [
            self::fraction(self::SMALL, 'SML', 3),
            self::fraction(self::BIG, 'BIG', 30),
        ]]);

        self::assertSame([
            ['id' => self::BIG, 'name' => 'Fractie BIG', 'abbreviation' => 'BIG', 'seats' => 30],
            ['id' => self::SMALL, 'name' => 'Fractie SML', 'abbreviation' => 'SML', 'seats' => 3],
        ], $this->getJson('/fraction'));
    }

    public function testLeavesDissolvedAndSeatlessPartiesOutButKeepsThemStored(): void
    {
        $this->sync(['Fractie' => [
            self::fraction(self::BIG, 'BIG', 30),
            self::fraction(self::SMALL, 'OLD', 5, ['DatumInactief' => '2025-11-11T00:00:00+01:00']),
            self::fraction('f0000000-0000-4000-8000-000000000003', 'GONE', null),
            self::fraction('f0000000-0000-4000-8000-000000000004', 'ZERO', 0),
        ]]);

        self::assertSame(['BIG'], array_column($this->getJson('/fraction'), 'abbreviation'));

        // No endpoint exposes earlier parties yet, so this is the one look behind the API.
        $stored = static::getContainer()->get(EntityManagerInterface::class)->getRepository(Fraction::class);
        self::assertSame(4, $stored->count([]));
    }
}
