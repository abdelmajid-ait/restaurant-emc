<?php

declare(strict_types=1);

namespace App\Domain;

use App\Entity\{Menu, PortionCuisine, Recette};
use App\Repository\MouvementStockRepository;
use Doctrine\ORM\EntityManagerInterface;

final readonly class DisponibiliteStock
{
    public function __construct(private EntityManagerInterface $em, private MouvementStockRepository $journal, private CalculBesoins $calcul)
    {
    }

    /** @return array<int, string> Disponible par ingrédient ; une valeur négative signale des portions à arbitrer. */
    public function disponibles(): array
    {
        $soldes = $this->journal->soldes();
        $actives = $this->em->createQuery('SELECT IDENTITY(p.plat) AS plat, COUNT(p.id) AS nombre FROM '.PortionCuisine::class.' p WHERE p.statut IN (:statuts) GROUP BY p.plat')
            ->setParameter('statuts', PortionCuisine::EN_COURS)->getArrayResult();
        foreach ($actives as $groupe) {
            $plat = $this->em->find(Recette::class, $groupe['plat']);
            $this->deduire($soldes, $this->calcul->recette($plat), (string) $groupe['nombre']);
        }

        return $soldes;
    }

    public function platDisponible(Recette $plat, ?array $disponibles = null): bool
    {
        return StockIngredients::manquant($this->calcul->recette($plat), $disponibles ?? $this->disponibles()) === null;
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
