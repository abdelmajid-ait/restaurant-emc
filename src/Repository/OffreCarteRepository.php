<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\OffreCarte;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<OffreCarte> */
final class OffreCarteRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, OffreCarte::class);
    }

    /** @return array<int, OffreCarte> Offres des cartes en vigueur, indexées par ID. */
    public function enVente(): array
    {
        return $this->createQueryBuilder('o', 'o.id')->addSelect('c', 'p', 'm', 'e', 'choix', 'platChoisi')
            ->join('o.carte', 'c')->leftJoin('o.plat', 'p')->leftJoin('o.menu', 'm')
            ->leftJoin('m.etapes', 'e')->leftJoin('e.options', 'choix')->leftJoin('choix.plat', 'platChoisi')
            ->where('c.debut <= :jour AND (c.fin IS NULL OR c.fin >= :jour)')
            ->setParameter('jour', new \DateTimeImmutable('today'), 'date_immutable')
            ->orderBy('c.nom', 'ASC')->addOrderBy('m.nom', 'DESC')->addOrderBy('p.nom', 'ASC')
            ->getQuery()->getResult();
    }
}
