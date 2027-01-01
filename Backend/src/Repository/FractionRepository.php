<?php

declare(strict_types=1);

namespace App\Repository;

use App\Dto\FractionDto;
use App\Entity\Fraction;
use App\Interface\DtoInterface;
use App\Interface\ImportDtoInterface;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\EntityManager;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Fraction>
 */
class FractionRepository extends ServiceEntityRepository implements ImportDtoInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Fraction::class);
    }
    public function saveDtoAsEntity(DtoInterface $dto): void
    {
        if (!$dto instanceof FractionDto) {
            throw new \InvalidArgumentException(sprintf('Expected %s, got %s', FractionDto::class, $dto::class));
        }

        if ($dto->id === null) {
            throw new \InvalidArgumentException('Fraction has no id');
        }

        $fraction = $this->find($dto->id) ?? new Fraction($dto->id);

        $fraction->setAbbreviation($dto->abbreviation);
        $fraction->setNameEn($dto->nameEN);
        $fraction->setNameNl($dto->nameNL);
        $fraction->setSeatCount($dto->seatCount);
        $fraction->setVoteCount($dto->voteCount);
        $fraction->setActiveFrom($dto->activeFrom);
        $fraction->setActiveUntil($dto->activeUntil);
        $fraction->setDeleted($dto->deleted ?? false);
        $fraction->setUpdatedAt($dto->modifiedOn);

        $this->getEntityManager()->persist($fraction);

        $this->flush();
    }

    public function flush(): void
    {
        $this->getEntityManager()->flush();
        $this->getEntityManager()->clear();
    }

    /**
     * @return list<array{id: string, name: ?string, abbreviation: ?string, seats: ?int}>
     */
    public function findActive(): array
    {
        return $this->createQueryBuilder('f')
            ->where('f.deleted = false')
            ->andWhere('f.activeUntil IS NULL OR f.activeUntil >= :now')
            ->andWhere('f.seatCount > 0')
            ->setParameter('now', new \DateTimeImmutable())
            ->orderBy('f.seatCount', 'DESC')
            ->addOrderBy('f.nameNl', 'ASC')
            ->select('f.id', 'f.nameNl AS name', 'f.abbreviation', 'f.seatCount AS seats')
            ->getQuery()
            ->getResult();
    }

    /**
     * Parties that stopped being active on or after the given date.
     *
     * @return list<Fraction>
     */
    public function findEndedSince(\DateTimeImmutable $since): array
    {
        return $this->createQueryBuilder('f')
            ->where('f.deleted = false')
            ->andWhere('f.activeUntil >= :since')
            ->andWhere('f.activeUntil < :now')
            ->setParameter('since', $since)
            ->setParameter('now', new \DateTimeImmutable())
            ->orderBy('f.activeUntil', 'DESC')
            ->addOrderBy('f.nameNl', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
