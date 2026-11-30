<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\{Commande, PortionCuisine};
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<PortionCuisine> */
final class PortionCuisineRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PortionCuisine::class);
    }

    /** @return array<int, list<PortionCuisine>> Une entrée par unité vendue, même pour un menu à plusieurs étapes. */
    public function parLigne(Commande $commande): array
    {
        $portions = $this->createQueryBuilder('p')->addSelect('l', 'o', 'e')
            ->join('p.ligne', 'l')->leftJoin('p.optionMenu', 'o')->leftJoin('o.etape', 'e')
            ->where('l.commande = :commande')->setParameter('commande', $commande)
            ->orderBy('l.id', 'ASC')->addOrderBy('p.id', 'ASC')->getQuery()->getResult();
        $lignes = [];
        foreach ($portions as $portion) {
            $lignes[$portion->ligne->getId()][] = $portion;
        }

        return $lignes;
    }

    /** @return array<string, array<int, list<PortionCuisine>>> Tables classées par leur plus ancienne portion dans chaque statut. */
    public function fileDeCuisine(): array
    {
        $portions = $this->createQueryBuilder('p')->addSelect('l', 'c', 't', 'o', 'e')
            ->join('p.ligne', 'l')->join('l.commande', 'c')->join('c.tableSalle', 't')
            ->leftJoin('p.optionMenu', 'o')->leftJoin('o.etape', 'e')
            ->where('p.statut IN (:actifs) OR (p.statut = :servi AND p.servieLe >= :debut)')
            ->setParameter('actifs', PortionCuisine::EN_COURS)->setParameter('servi', 'SERVI')
            ->setParameter('debut', new \DateTimeImmutable('today'))
            ->orderBy('p.envoyeeLe', 'ASC')->addOrderBy('p.id', 'ASC')->getQuery()->getResult();

        $file = [];
        foreach ($portions as $portion) {
            $file[$portion->statut][$portion->ligne->commande->tableSalle->numero][] = $portion;
        }

        return $file;
    }
}
