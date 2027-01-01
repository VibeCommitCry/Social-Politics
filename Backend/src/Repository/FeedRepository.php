<?php

declare(strict_types=1);

namespace App\Repository;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;

/**
 * Read queries behind the feed. Plain SQL, because picking each case's latest vote needs a window function.
 */
final class FeedRepository
{
    /** Motions and the three kinds of bill, as the record names them. */
    private const KINDS = ['Motie', 'Wetgeving', 'Initiatiefwetgeving', 'Begroting'];

    /**
     * Each listed case with its latest decision that has party votes. A decision without a known
     * activity date has no place in the order and does not count.
     */
    private const LATEST_VOTES = <<<'SQL'
        WITH voted AS (
            SELECT c.id, c.type AS kind, c.subject AS subject_line, d.id AS decision_id, d.text AS outcome,
                   a.date AS voted_at,
                   ROW_NUMBER() OVER (PARTITION BY c.id ORDER BY a.date DESC, d.modified_on DESC, d.id DESC) AS recency
            FROM goverment_case c
            INNER JOIN goverment_case_decision cd ON cd.goverment_case_id = c.id
            INNER JOIN decision d ON d.id = cd.decision_id AND COALESCE(d.deleted, 0) = 0
            INNER JOIN agenda_point p ON p.id = d.agenda_point_id
            INNER JOIN activity a ON a.id = p.activity_id AND a.date IS NOT NULL
            WHERE c.deleted = 0 AND c.type IN (:kinds)
              AND EXISTS (SELECT 1 FROM vote v WHERE v.decision_id = d.id AND COALESCE(v.deleted, 0) = 0)
        )
        SQL;

    public function __construct(
        private readonly Connection $connection,
    ) {}

    public function countCases(): int
    {
        $count = $this->connection->fetchOne(
            self::LATEST_VOTES . ' SELECT COUNT(*) FROM voted WHERE recency = 1',
            ['kinds' => self::KINDS],
            ['kinds' => ArrayParameterType::STRING],
        );
        \assert(is_numeric($count));

        return (int) $count;
    }

    /**
     * @return list<array{id: string, kind: string, subject_line: ?string, decision_id: string, outcome: ?string, voted_at: string}>
     */
    public function findCases(int $limit, int $offset): array
    {
        /** @var list<array{id: string, kind: string, subject_line: ?string, decision_id: string, outcome: ?string, voted_at: string}> */
        return $this->connection->fetchAllAssociative(
            self::LATEST_VOTES . sprintf(
                ' SELECT id, kind, subject_line, decision_id, outcome, voted_at FROM voted WHERE recency = 1'
                . ' ORDER BY voted_at DESC, id ASC LIMIT %d OFFSET %d',
                $limit,
                $offset,
            ),
            ['kinds' => self::KINDS],
            ['kinds' => ArrayParameterType::STRING],
        );
    }

    /**
     * One row per decision and party with at least one vote in favour. `split` is set when the same
     * party also has a vote against.
     *
     * @param list<string> $decisionIds
     *
     * @return list<array{decision_id: string, party_id: ?string, party_name: string, split: int|string}>
     */
    public function findPartiesInFavour(array $decisionIds): array
    {
        /** @var list<array{decision_id: string, party_id: ?string, party_name: string, split: int|string}> */
        return $this->connection->fetchAllAssociative(
            <<<'SQL'
                SELECT decision_id, fraction_id AS party_id, fraction_name AS party_name, MAX(type = 'Tegen') AS split
                FROM vote
                WHERE decision_id IN (:decisions) AND COALESCE(deleted, 0) = 0 AND fraction_name IS NOT NULL
                GROUP BY decision_id, fraction_id, fraction_name
                HAVING MAX(type = 'Voor') = 1
                ORDER BY MAX(fraction_size) DESC, fraction_name ASC
                SQL,
            ['decisions' => $decisionIds],
            ['decisions' => ArrayParameterType::STRING],
        );
    }
}
