<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Ingredient;
use App\Entity\MouvementStock;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<MouvementStock> */
final class MouvementStockRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, MouvementStock::class);
    }

    public function solde(Ingredient $ingredient, bool $lectureCourante = false): string
    {
        $query = $this->createQueryBuilder('m')->select('COALESCE(SUM(m.quantite), 0)')
            ->where('m.ingredient = :ingredient')->setParameter('ingredient', $ingredient)->getQuery();
        if ($lectureCourante) {
            $query->setLockMode(LockMode::PESSIMISTIC_WRITE);
        }

        return (string) $query->getSingleScalarResult();
    }

    /** @return array<int, string> Quantités comptables dans l'unité de stock. */
    public function soldes(): array
    {
        return $this->getEntityManager()->getConnection()->fetchAllKeyValue(
            'SELECT ingredient_id, SUM(quantite) FROM mouvement_stock GROUP BY ingredient_id'
        );
    }
}
