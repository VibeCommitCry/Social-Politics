<?php

declare(strict_types=1);

namespace App\Service;

use App\Interface\DtoInterface;
use App\Interface\FilterInterface;
use App\Interface\OdataInterface;
use App\Repository\SyncCursorRepository;
use DateTimeImmutable;
use DateTimeZone;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Walks records from the oldest change to the newest and remembers how far it got, so that
 * repeated runs with a per-run maximum reach everything and later pick up what changed.
 */
final class ResumableSync
{
    private const FORMAT = 'Y-m-d\TH:i:s\Z';

    public function __construct(
        private readonly OdataInterface $apiProvider,
        private readonly SyncCursorRepository $cursors,
        private readonly string $parliamentStart,
    ) {}

    public function parliamentStart(): DateTimeImmutable
    {
        return new DateTimeImmutable($this->parliamentStart, new DateTimeZone('Europe/Amsterdam'));
    }

    /**
     * Pages by modification time plus an offset within one second, not by an offset into the whole set:
     * records that change during a run then cannot push others past the page boundary.
     *
     * @template T of DtoInterface
     *
     * @param string|null $name where to remember the position; null for a one-off run from $modifiedSince
     * @param \Closure(?DateTimeImmutable, int): FilterInterface<T> $filter query for records modified since,
     *        skipping a number of them, ordered by modification time
     * @param \Closure(T): ?DateTimeImmutable $import stores a record and returns its modification time
     */
    public function run(
        ?string $name,
        \Closure $filter,
        \Closure $import,
        int $max,
        OutputInterface $output,
        bool $paginate = true,
        ?DateTimeImmutable $modifiedSince = null,
    ): int {
        // Another start date means another set of records, so it gets its own position.
        $name = $name === null ? null : $name . '@' . $this->parliamentStart;
        $stored = $name === null ? null : $this->cursors->position($name);

        $start = $stored ?? $modifiedSince?->setTimezone(new DateTimeZone('UTC'))->format(self::FORMAT);
        $since = $start;
        $skip = 0;
        $count = 0;

        do {
            $query = $filter($since === null ? null : new DateTimeImmutable($since), $skip);
            $pageSize = 0;
            $full = false;

            foreach ($this->apiProvider->search($query) as $dto) {
                $second = $import($dto)?->setTimezone(new DateTimeZone('UTC'))->format(self::FORMAT);
                $pageSize++;
                $count++;

                if ($second === null || $second === $since) {
                    $skip++;
                } else {
                    $since = $second;
                    $skip = 1;
                }

                if ($count % 250 === 0) {
                    $output->writeln("Synced {$count} so far...");
                }

                // Never stop inside the second this run started in, or the next run would not get past it.
                if ($count >= $max && ($second === null || $second !== $start)) {
                    $output->writeln("Reached max of {$max}, stopping.");
                    $full = true;
                    break;
                }
            }

            if ($name !== null && $since !== null) {
                $this->cursors->save($name, $since);
            }
        } while (!$full && $paginate && $pageSize === (int) $query->toQueryParams()['$top']);

        return $count;
    }
}
