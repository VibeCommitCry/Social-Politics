<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Tests\Support\ApiTestCase;

final class FractionPageTest extends ApiTestCase
{
    private const BIG = 'f0000000-0000-4000-8000-000000000001';
    private const SPLIT = 'f0000000-0000-4000-8000-000000000002';
    private const MERGED = 'f0000000-0000-4000-8000-000000000003';
    private const OLD = 'f0000000-0000-4000-8000-000000000004';
    private const DELETED = 'f0000000-0000-4000-8000-000000000005';
    private const UNKNOWN = 'f0000000-0000-4000-8000-00000000ffff';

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

    public function testOnePartyReturnsNameAbbreviationSeatsAndActivePeriod(): void
    {
        $this->sync(['Fractie' => [self::fraction(self::BIG, 'BIG', 30)]]);

        self::assertSame([
            'id' => self::BIG,
            'name' => 'Fractie BIG',
            'abbreviation' => 'BIG',
            'seats' => 30,
            'activeFrom' => '2025-11-12',
            'activeUntil' => null,
        ], $this->getJson('/fraction/' . self::BIG));
    }

    public function testEarlierPartiesOfTheCurrentParliamentAreListedApartNewestFirst(): void
    {
        $this->sync(['Fractie' => [
            self::fraction(self::BIG, 'BIG', 30),
            self::fraction(self::MERGED, 'MRG', 0, ['DatumInactief' => '2026-03-01T00:00:00+01:00']),
            self::fraction(self::SPLIT, 'REN', null, ['DatumInactief' => '2026-06-01T00:00:00+02:00']),
            // Ended before the current parliament began.
            self::fraction(self::OLD, 'OLD', 5, [
                'DatumActief' => '2023-12-06T00:00:00+01:00',
                'DatumInactief' => '2025-11-11T00:00:00+01:00',
            ]),
            self::fraction(self::DELETED, 'DEL', 2, [
                'DatumInactief' => '2026-03-01T00:00:00+01:00',
                'Verwijderd' => true,
            ]),
        ]]);

        self::assertSame([
            [
                'id' => self::SPLIT,
                'name' => 'Fractie REN',
                'abbreviation' => 'REN',
                'seats' => null,
                'activeFrom' => '2025-11-12',
                'activeUntil' => '2026-06-01',
            ],
            [
                'id' => self::MERGED,
                'name' => 'Fractie MRG',
                'abbreviation' => 'MRG',
                'seats' => 0,
                'activeFrom' => '2025-11-12',
                'activeUntil' => '2026-03-01',
            ],
        ], $this->getJson('/fraction/earlier'));
        self::assertSame(['BIG'], array_column($this->getJson('/fraction'), 'abbreviation'));
    }

    public function testASplitOffPartyIsItsOwnParty(): void
    {
        $this->sync(['Fractie' => [
            self::fraction(self::BIG, 'BIG', 27),
            self::fraction(self::SPLIT, 'Groep Split', 3, ['DatumActief' => '2026-02-01T00:00:00+01:00']),
        ]]);

        self::assertSame([self::BIG, self::SPLIT], array_column($this->getJson('/fraction'), 'id'));

        $split = $this->getJson('/fraction/' . self::SPLIT);
        self::assertSame('Groep Split', $split['abbreviation']);
        self::assertSame(3, $split['seats']);
        self::assertSame('2026-02-01', $split['activeFrom']);
        self::assertSame(27, $this->getJson('/fraction/' . self::BIG)['seats']);
    }

    public function testUnknownDeletedOrMalformedIdReturnsA404InJson(): void
    {
        $this->sync(['Fractie' => [self::fraction(self::DELETED, 'DEL', 2, ['Verwijderd' => true])]]);

        foreach ([self::UNKNOWN, self::DELETED, 'not-an-id'] as $id) {
            $this->client->request('GET', '/fraction/' . $id);

            self::assertResponseStatusCodeSame(404);
            self::assertResponseFormatSame('json');
            self::assertSame(
                ['error' => 'Party not found'],
                json_decode((string) $this->client->getResponse()->getContent(), true),
            );
        }
    }
}
