<?php

declare(strict_types=1);

namespace App\Allergenes;

use App\Entity\{Menu, OffreCarte, Recette};
use Doctrine\DBAL\Connection;

final readonly class AllergenesCarte
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * @param iterable<OffreCarte|Recette|Menu> $articles
     * @return array{recettes: array<int, BilanAllergenes>, menus: array<int, BilanAllergenes>}
     */
    public function fiches(iterable $articles): array
    {
        [$directs, $bases] = $this->compositions();
        $recettes = $menus = [];
        foreach ($articles as $article) {
            if ($article instanceof OffreCarte) {
                $article = $article->plat ?? $article->menu;
            }
            if ($article instanceof Recette) {
                $this->recette($article->getId(), $directs, $bases, $recettes);
                continue;
            }
            $bilan = new BilanAllergenes($article->getEtapes()->isEmpty());
            foreach ($article->getEtapes() as $etape) {
                if ($etape->getOptions()->isEmpty()) {
                    $bilan->aConfirmer = true;
                }
                foreach ($etape->getPlats() as $plat) {
                    $bilan->reunir($this->recette($plat->getId(), $directs, $bases, $recettes));
                }
            }
            $menus[$article->getId()] = $bilan;
        }

        return ['recettes' => $recettes, 'menus' => $menus];
    }

    /** Les jointures externes gardent aussi les ingrédients sans référence et les produits sans mention. */
    private function compositions(): array
    {
        $directs = $bases = [];
        $lignes = $this->db->iterateAssociative(<<<'SQL'
            SELECT c.recette_id, c.base_id, p.etat_allergenes, a.nom, m.mention
            FROM composant_recette c
            LEFT JOIN produit_achete p ON p.ingredient_id = c.ingredient_id AND p.utilisable = 1
            LEFT JOIN mention_allergene m ON m.produit_id = p.id
            LEFT JOIN allergene a ON a.id = m.allergene_id
            SQL);
        foreach ($lignes as $ligne) {
            $id = $ligne['recette_id'];
            $bilan = $directs[$id] ??= new BilanAllergenes();
            if ($ligne['base_id'] !== null) {
                $bases[$id][] = (int) $ligne['base_id'];
                continue;
            }
            if ($ligne['etat_allergenes'] !== 'VERIFIE') {
                $bilan->aConfirmer = true;
            }
            if ($ligne['nom'] !== null) {
                $bilan->ajouter($ligne['nom'], $ligne['mention']);
            }
        }

        return [$directs, $bases];
    }

    private function recette(int $id, array $directs, array $bases, array &$recettes, array $chemin = []): BilanAllergenes
    {
        if (isset($recettes[$id])) {
            return $recettes[$id];
        }
        if (!isset($directs[$id]) || isset($chemin[$id])) {
            return $recettes[$id] = new BilanAllergenes(aConfirmer: true);
        }
        $chemin[$id] = true;
        $bilan = $directs[$id];
        foreach ($bases[$id] ?? [] as $base) {
            $bilan->reunir($this->recette($base, $directs, $bases, $recettes, $chemin));
        }

        return $recettes[$id] = $bilan;
    }
}
