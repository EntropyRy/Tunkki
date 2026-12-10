<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Email;
use App\Entity\EmailSendJob;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<EmailSendJob> */
final class EmailSendJobRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, EmailSendJob::class);
    }

    public function findLatestForEmail(Email $email): ?EmailSendJob
    {
        return $this->createQueryBuilder('job')
            ->where('job.email = :email')
            ->setParameter('email', $email)
            ->orderBy('job.id', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }
}
