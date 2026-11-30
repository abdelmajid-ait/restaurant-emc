<?php

declare(strict_types=1);

namespace App\Domain;

use App\Entity\Ingredient;
use App\Repository\MouvementStockRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

final readonly class StockIngredients
{
    public function __construct(private EntityManagerInterface $em, private MouvementStockRepository $journal)
    {
    }

    /** @param iterable<Ingredient> $ingredients Dans la transaction englobante, avant toute lecture de solde ou de CUMP. */
    public function verrouiller(iterable $ingredients): void
    {
        $parId = [];
        foreach ($ingredients as $ingredient) {
            $parId[$ingredient->getId()] = $ingredient;
        }
        ksort($parId, SORT_NUMERIC);
        foreach ($parId as $ingredient) {
            $this->em->refresh($ingredient, LockMode::PESSIMISTIC_WRITE);
        }
    }

    public function verifierSortie(array $besoins): void
    {
        $this->verrouiller(array_column($besoins, 'ingredient'));
        self::exiger($besoins, $this->journal->soldes());
    }

    public static function manquant(array $besoins, array $soldes): ?Ingredient
    {
        foreach ($besoins as ['ingredient' => $ingredient, 'quantite' => $quantite]) {
            if (bccomp($soldes[$ingredient->getId()] ?? '0', $quantite, 6) < 0) {
                return $ingredient;
            }
        }

        return null;
    }

    public static function exiger(array $besoins, array $soldes): void
    {
        if ($ingredient = self::manquant($besoins, $soldes)) {
            throw new \DomainException('Stock insuffisant : '.$ingredient->nom.'.');
        }
    }
}
