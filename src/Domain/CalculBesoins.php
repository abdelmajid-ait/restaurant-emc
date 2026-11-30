<?php

declare(strict_types=1);

namespace App\Domain;

use App\Entity\{Ingredient, Menu, OptionMenu, Recette, Unite};

final readonly class CalculBesoins
{
    private const PRECISION = 24;

    public function __construct(private ConversionUnites $conversion = new ConversionUnites())
    {
    }

    /** @return array<int, array{ingredient: Ingredient, quantite: string}> */
    public function recette(Recette $recette, string $production = '1', Unite|string|null $unite = null, array $chemin = []): array
    {
        Decimal::verifierQuantite($production);
        $production = $this->conversion->convertir($production, $unite ?? $recette->unite, $recette->unite, self::PRECISION);
        $besoins = [];
        $this->decomposer($recette, $production, $chemin, $besoins);
        // Une seule quantification par ingrédient et par portion, après addition de tous les chemins.
        foreach ($besoins as $cle => $ligne) {
            $quantite = $ligne['quantite'];
            $arrondie = bcadd($quantite, '0', 6);
            if (bccomp($quantite, $arrondie, self::PRECISION) > 0) {
                $arrondie = bcadd($arrondie, '0.000001', 6);
            }
            $besoins[$cle]['quantite'] = $arrondie;
        }

        return $besoins;
    }

    private function decomposer(Recette $recette, string $production, array $chemin, array &$besoins): void
    {
        $id = spl_object_id($recette);
        if (isset($chemin[$id])) {
            throw new \DomainException('Cycle entre préparations.');
        }
        $chemin[$id] = true;
        Decimal::verifierQuantite($recette->rendement);
        if ($recette->getComposants()->isEmpty()) {
            throw new \DomainException('Recette sans composant : '.$recette->nom.'.');
        }
        foreach ($recette->getComposants() as $composant) {
            $ingredient = $composant->ingredient;
            $cible = $ingredient?->uniteStock ?? $composant->base->unite;
            $contenu = $this->conversion->convertir($composant->quantite, $composant->unite, $cible, self::PRECISION);
            $quantite = bcdiv(bcmul($contenu, $production, self::PRECISION), $recette->rendement, self::PRECISION);
            if (bccomp($quantite, '0', self::PRECISION) <= 0) {
                throw new \DomainException('Quantité non représentable dans la recette '.$recette->nom.'.');
            }
            if ($ingredient === null) {
                $this->decomposer($composant->base, $quantite, $chemin, $besoins);
                continue;
            }
            $cle = spl_object_id($ingredient);
            $besoins[$cle] = ['ingredient' => $ingredient, 'quantite' => bcadd($besoins[$cle]['quantite'] ?? '0', $quantite, self::PRECISION)];
        }
    }

    /** @param iterable<Recette> $plats Une occurrence par portion vendue. */
    public function plats(iterable $plats): array
    {
        $besoins = [];
        foreach ($plats as $plat) {
            if ($plat->type !== 'PLAT') {
                throw new \DomainException('Seuls les plats sont vendus par portion.');
            }
            foreach ($this->recette($plat) as $cle => $ligne) {
                $ligne['quantite'] = bcadd($besoins[$cle]['quantite'] ?? '0', $ligne['quantite'], 6);
                $besoins[$cle] = $ligne;
            }
        }

        return $besoins;
    }

    /** @param list<OptionMenu> $choix */
    public function menu(Menu $menu, array $choix): array
    {
        return $this->plats(array_column($menu->ordonnerChoix($choix), 'plat'));
    }
}
