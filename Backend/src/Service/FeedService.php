<?php

declare(strict_types=1);

namespace App\Service;

use App\Repository\FeedRepository;

final class FeedService
{
    public function __construct(
        private readonly FeedRepository $feedRepository,
    ) {}

    /**
     * @return array{
     *     items: list<array{id: string, kind: string, subjectLine: ?string, voteDate: string, outcome: ?string, partiesInFavour: list<array{id: ?string, name: string, split: bool}>}>,
     *     page: int,
     *     perPage: int,
     *     total: int
     * }
     */
    public function getPage(int $page, int $perPage): array
    {
        $cases = $this->feedRepository->findCases($perPage, ($page - 1) * $perPage);

        $parties = [];
        if ($cases !== []) {
            foreach ($this->feedRepository->findPartiesInFavour(array_column($cases, 'decision_id')) as $row) {
                $parties[$row['decision_id']][] = [
                    'id' => $row['party_id'],
                    'name' => $row['party_name'],
                    'split' => (bool) $row['split'],
                ];
            }
        }

        return [
            'items' => array_map(static fn(array $case) => [
                'id' => $case['id'],
                'kind' => $case['kind'],
                'subjectLine' => $case['subject_line'],
                // The column holds Amsterdam wall-clock time, so its date part is the Amsterdam date.
                'voteDate' => substr($case['voted_at'], 0, 10),
                'outcome' => $case['outcome'],
                'partiesInFavour' => $parties[$case['decision_id']] ?? [],
            ], $cases),
            'page' => $page,
            'perPage' => $perPage,
            'total' => $this->feedRepository->countCases(),
        ];
    }
}
