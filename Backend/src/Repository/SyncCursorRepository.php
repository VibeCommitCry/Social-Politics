<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\SyncCursor;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<SyncCursor>
 */
final class SyncCursorRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, SyncCursor::class);
    }

    public function position(string $name): ?string
    {
        return $this->find($name)?->getPosition();
    }

    public function save(string $name, string $position): void
    {
        $cursor = $this->find($name)?->setPosition($position) ?? new SyncCursor($name, $position);

        $this->getEntityManager()->persist($cursor);
        $this->getEntityManager()->flush();
        $this->getEntityManager()->clear();
    }
}
