<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Recette;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\Query;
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

    /** Le catalogue est petit. Les lecteurs partagent ce verrou, les éditions du graphe sont exclusives. */
    public function verrouillerGraphe(LockMode $mode): void
    {
        $this->createQueryBuilder('r')->select('r.id')->orderBy('r.id')->getQuery()
            ->setLockMode($mode)->getScalarResult();
    }

    public function relireCompositions(): void
    {
        $this->createQueryBuilder('r')->addSelect('c')->leftJoin('r.composants', 'c')->getQuery()
            ->setHint(Query::HINT_REFRESH, true)->getResult();
    }
}
