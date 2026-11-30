<?php

declare(strict_types=1);

namespace App\Gestion;

use App\Domain\DisponibiliteStock;
use App\Entity\Ingredient;
use Doctrine\ORM\EntityManagerInterface;

final readonly class TableauDeBord
{
    public function __construct(private EntityManagerInterface $em, private DisponibiliteStock $stock)
    {
    }

    public function ventes(): array
    {
        // Une portion servie = une observation. Le libellé de la dernière vente servie de ce plat
        // permet de le renommer sans scinder ses résultats ni relire le catalogue courant.
        $plats = $this->em->getConnection()->fetchAllAssociative(<<<'SQL'
            SELECT v.plat_id, p.libelle_plat AS libelle, v.volume, v.recette, v.cout, v.marge
            FROM (
                SELECT plat_id, MAX(id) AS derniere, COUNT(*) AS volume, SUM(part_prix_ht) AS recette,
                       SUM(cout_matiere_ht) AS cout, SUM(part_prix_ht - cout_matiere_ht) AS marge
                FROM portion_cuisine WHERE statut = 'SERVI' GROUP BY plat_id
            ) v JOIN portion_cuisine p ON p.id = v.derniere
            ORDER BY v.volume DESC, v.recette DESC, p.libelle_plat, v.plat_id
            SQL);
        $volume = 0;
        $recette = '0.00';
        $marge = '0.000000';
        foreach ($plats as $i => $plat) {
            $volume += (int) $plat['volume'];
            $recette = bcadd($recette, $plat['recette'], 2);
            $marge = bcadd($marge, $plat['marge'], 6);
            $plats[$i]['moyenne'] = bcdiv($plat['marge'], (string) $plat['volume'], 6);
        }
        $parRecette = $plats;
        usort($parRecette, static fn (array $a, array $b): int => bccomp($b['recette'], $a['recette'], 2));

        return [
            'plats' => $plats, 'volume' => $volume, 'recette' => $recette, 'marge' => $marge,
            'parVolume' => array_slice($plats, 0, 5), 'parRecette' => array_slice($parRecette, 0, 5),
        ];
    }

    public function reapprovisionnements(): array
    {
        $situation = $this->stock->situation();
        $ingredients = $this->em->getRepository(Ingredient::class)->createQueryBuilder('i')
            ->addSelect('u')->join('i.uniteStock', 'u')->orderBy('i.nom', 'ASC')->addOrderBy('i.id', 'ASC')->getQuery()->getResult();
        $suggestions = [];
        foreach ($ingredients as $ingredient) {
            $id = $ingredient->getId();
            $disponible = $situation['disponible'][$id] ?? '0';
            if (bccomp($disponible, $ingredient->seuil, 6) >= 0) {
                continue;
            }
            $theorique = $situation['theorique'][$id] ?? '0';
            $suggestions[] = [
                'ingredient' => $ingredient, 'theorique' => $theorique, 'reserve' => bcsub($theorique, $disponible, 6),
                'disponible' => $disponible, 'aRecevoir' => bcsub($ingredient->seuil, $disponible, 6),
            ];
        }

        return $suggestions;
    }
}
