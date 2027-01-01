<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Tests\Support\ApiTestCase;

final class FeedTest extends ApiTestCase
{
    private const VVD = 'f0000000-0000-4000-8000-000000000001';
    private const D66 = 'f0000000-0000-4000-8000-000000000002';
    private const PVV = 'f0000000-0000-4000-8000-000000000003';

    private static function id(string $prefix, int $n): string
    {
        return sprintf('%s0000000-0000-4000-8000-%012d', $prefix, $n);
    }

    /**
     * The official record in which each case has its decisions, each decision taken in its own meeting.
     *
     * @param array<int, array{
     *     kind?: string,
     *     subject?: string,
     *     decisions: list<array{date: string, outcome?: string, votes?: list<array{string, string, string, 3?: int}>}>
     * }> $cases keyed by case number; a vote is [party id, party name, Voor|Tegen, party size]
     *
     * @return array<string, list<array<string, mixed>>>
     */
    private static function record(array $cases): array
    {
        $record = ['Activiteit' => [], 'Agendapunt' => [], 'Zaak' => [], 'Stemming' => [], 'Fractie' => []];
        foreach ([self::VVD => 'VVD', self::D66 => 'D66', self::PVV => 'PVV'] as $id => $name) {
            $record['Fractie'][] = ['Id' => $id, 'Afkorting' => $name, 'NaamNL' => $name, 'AantalZetels' => 20];
        }

        $n = 0;
        $vote = 0;
        foreach ($cases as $number => $case) {
            $decisions = [];
            foreach ($case['decisions'] as $decision) {
                $n++;
                $record['Activiteit'][] = ['Id' => self::id('a', $n), 'Datum' => $decision['date']];
                $record['Agendapunt'][] = ['Id' => self::id('b', $n), 'Activiteit_Id' => self::id('a', $n)];
                $decisions[] = [
                    'Id' => self::id('d', $n),
                    'Agendapunt_Id' => self::id('b', $n),
                    'BesluitTekst' => $decision['outcome'] ?? 'Aangenomen.',
                ];
                foreach ($decision['votes'] ?? [[self::VVD, 'VVD', 'Voor']] as $cast) {
                    $record['Stemming'][] = [
                        'Id' => self::id('e', ++$vote),
                        'Besluit_Id' => self::id('d', $n),
                        'Fractie_Id' => $cast[0],
                        'FractieNaam' => $cast[1],
                        'Soort' => $cast[2],
                        'FractieGrootte' => $cast[3] ?? 20,
                    ];
                }
            }
            $record['Zaak'][] = [
                'Id' => self::id('c', $number),
                'Soort' => $case['kind'] ?? 'Motie',
                'Onderwerp' => $case['subject'] ?? 'Motie ' . $number,
                'Besluit' => $decisions,
            ];
        }

        return $record;
    }

    /**
     * @param array<string, list<array<string, mixed>>> $record
     */
    private function syncCompletely(array $record): void
    {
        // Agenda points are fetched for stored decisions, so the second run brings in the vote dates.
        $this->sync($record);
        $this->sync($record);
    }

    /**
     * @return list<array{id: string, voteDate: string, outcome: ?string, partiesInFavour: list<array{id: ?string, name: string, split: bool}>}>
     */
    private function items(string $uri = '/feed'): array
    {
        /** @var list<array{id: string, voteDate: string, outcome: ?string, partiesInFavour: list<array{id: ?string, name: string, split: bool}>}> */
        return $this->getJson($uri)['items'];
    }

    /**
     * @return list<string>
     */
    private function listedCases(string $uri = '/feed'): array
    {
        return array_column($this->items($uri), 'id');
    }

    public function testACardShowsWhatWasAskedWhenItWasVotedTheOutcomeAndThePartiesInFavour(): void
    {
        $this->syncCompletely(self::record([1 => [
            'subject' => 'Motie over betaalbare huren',
            'decisions' => [['date' => '2026-03-10T14:00:00+01:00', 'outcome' => 'Verworpen.', 'votes' => [
                [self::D66, 'D66', 'Voor', 26],
                [self::VVD, 'VVD', 'Voor', 22],
                [self::PVV, 'PVV', 'Tegen', 19],
            ]]],
        ]]));

        self::assertSame([
            'items' => [[
                'id' => self::id('c', 1),
                'kind' => 'Motie',
                'subjectLine' => 'Motie over betaalbare huren',
                'voteDate' => '2026-03-10',
                'outcome' => 'Verworpen.',
                'partiesInFavour' => [
                    ['id' => self::D66, 'name' => 'D66', 'split' => false],
                    ['id' => self::VVD, 'name' => 'VVD', 'split' => false],
                ],
            ]],
            'page' => 1,
            'perPage' => 20,
            'total' => 1,
        ], $this->getJson('/feed'));
    }

    public function testAPartyWhoseMembersVotedBothWaysIsMarkedAsSplit(): void
    {
        $this->syncCompletely(self::record([1 => ['decisions' => [['date' => '2026-03-10T14:00:00+01:00', 'votes' => [
            [self::VVD, 'VVD', 'Voor'],
            [self::VVD, 'VVD', 'Voor'],
            [self::VVD, 'VVD', 'Tegen'],
        ]]]]]));

        self::assertSame(
            [['id' => self::VVD, 'name' => 'VVD', 'split' => true]],
            $this->items()[0]['partiesInFavour'],
        );
    }

    public function testOnlyMotionsAndBillsWithPartyVotesAreListed(): void
    {
        $voted = [['date' => '2026-03-10T14:00:00+01:00']];
        $this->syncCompletely(self::record([
            1 => ['kind' => 'Motie', 'decisions' => $voted],
            2 => ['kind' => 'Wetgeving', 'decisions' => $voted],
            3 => ['kind' => 'Initiatiefwetgeving', 'decisions' => $voted],
            4 => ['kind' => 'Begroting', 'decisions' => $voted],
            5 => ['kind' => 'Amendement', 'decisions' => $voted],
            6 => ['kind' => 'Brief regering', 'decisions' => $voted],
            7 => ['kind' => 'Motie', 'decisions' => [['date' => '2026-03-10T14:00:00+01:00', 'votes' => []]]],
            8 => ['kind' => 'Motie', 'decisions' => []],
        ]));

        self::assertSame(
            [self::id('c', 1), self::id('c', 2), self::id('c', 3), self::id('c', 4)],
            $this->listedCases(),
        );
        self::assertSame(4, $this->getJson('/feed')['total']);
    }

    public function testACaseVotedOnMoreThanOnceAppearsOnceWithItsLatestVote(): void
    {
        $this->syncCompletely(self::record([1 => ['decisions' => [
            ['date' => '2026-04-01T14:00:00+02:00', 'outcome' => 'Aangenomen.', 'votes' => [[self::D66, 'D66', 'Voor']]],
            ['date' => '2026-03-01T14:00:00+01:00', 'outcome' => 'Aangehouden.'],
            // A later step without a vote does not move the vote date.
            ['date' => '2026-05-01T14:00:00+02:00', 'votes' => []],
        ]]]));

        $items = $this->items();

        self::assertCount(1, $items);
        self::assertSame('2026-04-01', $items[0]['voteDate']);
        self::assertSame('Aangenomen.', $items[0]['outcome']);
        self::assertSame(['D66'], array_column($items[0]['partiesInFavour'], 'name'));
    }

    public function testNewestVoteComesFirstByTheAmsterdamDateOfTheMeeting(): void
    {
        $this->syncCompletely(self::record([
            1 => ['decisions' => [['date' => '2026-03-01T14:00:00+01:00']]],
            // Already the next day in Amsterdam.
            2 => ['decisions' => [['date' => '2026-03-01T23:30:00Z']]],
            3 => ['decisions' => [['date' => '2026-02-01T14:00:00+01:00']]],
        ]));

        $items = $this->items();

        self::assertSame([self::id('c', 2), self::id('c', 1), self::id('c', 3)], array_column($items, 'id'));
        self::assertSame(['2026-03-02', '2026-03-01', '2026-02-01'], array_column($items, 'voteDate'));
    }

    public function testTheFeedIsPaginatedWithACappedPageSize(): void
    {
        $cases = [];
        for ($i = 1; $i <= 101; $i++) {
            $cases[$i] = ['decisions' => [['date' => sprintf('2026-03-01T%02d:%02d:00+01:00', intdiv($i, 60), $i % 60)]]];
        }
        $this->syncCompletely(self::record($cases));

        self::assertSame([self::id('c', 101), self::id('c', 100)], $this->listedCases('/feed?perPage=2'));
        self::assertSame([self::id('c', 99), self::id('c', 98)], $this->listedCases('/feed?perPage=2&page=2'));
        self::assertSame([], $this->listedCases('/feed?page=7'));
        self::assertCount(20, $this->listedCases());

        $capped = $this->getJson('/feed?perPage=1000');
        self::assertSame(100, $capped['perPage']);
        self::assertCount(100, $this->items('/feed?perPage=1000'));
        self::assertSame(101, $capped['total']);

        $nonsense = $this->getJson('/feed?page=-3&perPage=abc');
        self::assertSame([1, 20], [$nonsense['page'], $nonsense['perPage']]);
    }

    public function testTheNumberOfQueriesDoesNotGrowWithTheNumberOfCards(): void
    {
        $voted = ['decisions' => [['date' => '2026-03-10T14:00:00+01:00']]];
        $this->syncCompletely(self::record([1 => $voted, 2 => $voted, 3 => $voted]));

        $queries = static::getContainer()->get('doctrine.debug_data_holder');

        $queries->reset();
        self::assertCount(1, $this->listedCases('/feed?perPage=1'));
        $forOne = \count($queries->getData()['default']);
        self::assertGreaterThan(0, $forOne);

        $queries->reset();
        self::assertCount(3, $this->listedCases('/feed?perPage=3'));

        self::assertCount($forOne, $queries->getData()['default']);
    }

    public function testAnEmptyRecordGivesAnEmptyFeed(): void
    {
        $this->sync([]);

        self::assertSame(['items' => [], 'page' => 1, 'perPage' => 20, 'total' => 0], $this->getJson('/feed'));
    }
}
