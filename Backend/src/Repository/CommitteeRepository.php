<?php

declare(strict_types=1);

namespace App\Repository;

use App\Dto\CommitteeDto;
use App\Entity\Activity;
use App\Entity\Committee;
use App\Interface\DtoInterface;
use App\Interface\ImportDtoInterface;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Committee>
 */
class CommitteeRepository extends ServiceEntityRepository implements ImportDtoInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Committee::class);
    }

    public function saveDtoAsEntity(DtoInterface $dto): void
    {
        if (!$dto instanceof CommitteeDto) {
            throw new \InvalidArgumentException(sprintf('Expected %s, got %s', CommitteeDto::class, $dto::class));
        }

        if ($dto->id === null) {
            throw new \InvalidArgumentException('Committee has no id');
        }

        $committee = $this->find($dto->id) ?? new Committee($dto->id);

        $committee->setNumber($dto->number);
        $committee->setAbbreviation($dto->abbreviation);
        $committee->setNameNl($dto->nameNL);
        $committee->setNameEn($dto->nameEN);
        $committee->setType($dto->type);
        $committee->setActiveFrom($dto->activeFrom);
        $committee->setActiveUntil($dto->activeUntil);
        $committee->setDeleted($dto->deleted ?? false);
        $committee->setUpdatedAt($dto->modifiedOn);

        $this->getEntityManager()->persist($committee);

        $this->getEntityManager()->flush();

        $this->linkPendingActivities($committee);

        $this->getEntityManager()->clear();
    }

    /**
     * Activities synced before this committee existed are linked now, so sync order does not matter.
     */
    private function linkPendingActivities(Committee $committee): void
    {
        $this->getEntityManager()->createQuery(
            'UPDATE ' . Activity::class . ' a SET a.leadCommittee = :committee'
            . ' WHERE a.leadCommitteeSourceId = :id AND a.leadCommittee IS NULL'
        )
            ->setParameter('committee', $committee->getId())
            ->setParameter('id', $committee->getId())
            ->execute();
    }

    public function flush(): void
    {
        $this->getEntityManager()->flush();
        $this->getEntityManager()->clear();
    }
}
