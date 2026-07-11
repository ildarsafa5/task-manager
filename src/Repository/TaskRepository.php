<?php

namespace App\Repository;

use App\Entity\Task;
use App\Enum\TaskStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;


class TaskRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Task::class);
    }


    public function findByStatus(?TaskStatus $status): array
    {
        if ($status === null) {
            return $this->findBy([], ['createdAt' => 'ASC']);
        }

        return $this->findBy(['status' => $status], ['createdAt' => 'ASC']);
    }


    public function findByFilters(?TaskStatus $status, ?\DateTimeImmutable $from, ?\DateTimeImmutable $to): array
    {
        $qb = $this->createQueryBuilder('t')
            ->orderBy('t.createdAt', 'ASC');

        if ($status !== null) {
            $qb->andWhere('t.status = :status')
                ->setParameter('status', $status);
        }

        if ($from !== null) {
            $qb->andWhere('t.updatedAt >= :from')
                ->setParameter('from', $from);
        }

        if ($to !== null) {
            $qb->andWhere('t.updatedAt <= :to')
                ->setParameter('to', $to);
        }

        return $qb->getQuery()->getResult();
    }


    public function countByStatus(TaskStatus $status): int
    {
        return (int) $this->createQueryBuilder('t')
            ->select('COUNT(t.id)')
            ->andWhere('t.status = :status')
            ->setParameter('status', $status)
            ->getQuery()
            ->getSingleScalarResult();
    }


    public function findOldestPending(): ?Task
    {
        return $this->createQueryBuilder('t')
            ->andWhere('t.status = :status')
            ->setParameter('status', TaskStatus::PENDING)
            ->orderBy('t.createdAt', 'ASC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }
}
