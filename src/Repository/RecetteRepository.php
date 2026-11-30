<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Recette;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Recette> */
final class RecetteRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Recette::class);
    }

    public function parType(string $type): QueryBuilder
    {
        return $this->createQueryBuilder('r')->where('r.type = :type')->setParameter('type', $type)->orderBy('r.nom', 'ASC');
    }
}
