<?php

declare(strict_types=1);

namespace App\Domain;

use App\Entity\{Menu, PortionCuisine, Recette};
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\ORM\EntityManagerInterface;

final readonly class DisponibiliteStock
{
    public function __construct(private EntityManagerInterface $em, private CalculBesoins $calcul)
    {
    }

    /** @return array<int, string> Disponible par ingrédient ; une valeur négative signale des portions à arbitrer. */
    public function disponibles(): array
    {
        return $this->situation()['disponible'];
    }

    /** @return array{theorique: array<int, string>, disponible: array<int, string>} Même instant pour les deux colonnes. */
    public function situation(): array
    {
        // Une même lecture InnoDB : un service concurrent ne peut pas disparaître des réservations
        // après la lecture du journal mais avant celle des portions.
        $groupes = $this->em->getConnection()->fetchAllAssociative(<<<'SQL'
            SELECT ingredient_id, NULL AS plat_id, SUM(quantite) AS quantite FROM mouvement_stock GROUP BY ingredient_id
            UNION ALL
            SELECT NULL, plat_id, COUNT(*) FROM portion_cuisine WHERE statut IN (?) GROUP BY plat_id
            SQL, [PortionCuisine::EN_COURS], [ArrayParameterType::STRING]);
        $theorique = $soldes = [];
        foreach ($groupes as $groupe) {
            if ($groupe['plat_id'] === null) {
                $id = $groupe['ingredient_id'];
                $theorique[$id] = (string) $groupe['quantite'];
                $soldes[$id] = bcadd($soldes[$id] ?? '0', $theorique[$id], 6);
            } else {
                $plat = $this->em->find(Recette::class, $groupe['plat_id']);
                $this->deduire($soldes, $this->calcul->recette($plat), (string) $groupe['quantite']);
            }
        }

        return ['theorique' => $theorique, 'disponible' => $soldes];
    }

    public function platDisponible(Recette $plat, ?array $disponibles = null): bool
    {
        return StockIngredients::manquant($this->calcul->recette($plat), $disponibles ?? $this->disponibles()) === null;
    }

    /** @return array<int, list<string>> Portions en cours et ingrédients dont les réservations dépassent le stock. */
    public function portionsAArbitrer(array $disponibles): array
    {
        $deficits = array_filter($disponibles, static fn (string $quantite): bool => bccomp($quantite, '0', 6) < 0);
        $alertes = [];
        if ($deficits !== []) {
            foreach ($this->em->getRepository(PortionCuisine::class)->findBy(['statut' => PortionCuisine::EN_COURS]) as $portion) {
                foreach ($this->calcul->recette($portion->plat) as ['ingredient' => $ingredient]) {
                    if (isset($deficits[$ingredient->getId()])) {
                        $alertes[$portion->getId()][] = $ingredient->nom;
                    }
                }
            }
        }

        return $alertes;
    }

    public function menuDisponible(Menu $menu, ?array $disponibles = null): bool
    {
        $etapes = [];
        $parPlat = [];
        foreach ($menu->getEtapes() as $etape) {
            $options = [];
            foreach ($etape->getPlats() as $plat) {
                $options[] = $parPlat[$plat->getId()] ??= $this->calcul->recette($plat);
            }
            $etapes[] = $options;
        }

        return $etapes !== [] && $this->combinaisonRealisable($etapes, 0, $disponibles ?? $this->disponibles());
    }

    private function combinaisonRealisable(array $etapes, int $position, array $stock): bool
    {
        if ($position === count($etapes)) {
            return true;
        }
        foreach ($etapes[$position] as $besoins) {
            if (StockIngredients::manquant($besoins, $stock) !== null) {
                continue;
            }
            $reste = $stock;
            $this->deduire($reste, $besoins);
            if ($this->combinaisonRealisable($etapes, $position + 1, $reste)) {
                return true;
            }
        }

        return false;
    }

    private function deduire(array &$stock, array $besoins, string $nombre = '1'): void
    {
        foreach ($besoins as ['ingredient' => $ingredient, 'quantite' => $quantite]) {
            $id = $ingredient->getId();
            $stock[$id] = bcsub($stock[$id] ?? '0', bcmul($quantite, $nombre, 6), 6);
        }
    }
}
