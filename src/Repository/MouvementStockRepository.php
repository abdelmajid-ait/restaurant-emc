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

    /** @return array{theorique: string, dernier: int} À lire sous le verrou de l'ingrédient. */
    public function etatComptage(Ingredient $ingredient): array
    {
        $etat = $this->getEntityManager()->getConnection()->fetchAssociative(
            'SELECT COALESCE(SUM(quantite), 0) AS theorique, COALESCE(MAX(id), 0) AS dernier FROM mouvement_stock WHERE ingredient_id = ?',
            [$ingredient->getId()]
        );

        return ['theorique' => (string) $etat['theorique'], 'dernier' => (int) $etat['dernier']];
    }
}
