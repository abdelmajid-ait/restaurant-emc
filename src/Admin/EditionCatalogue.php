<?php

declare(strict_types=1);

namespace App\Admin;

use App\Entity\{ComposantRecette, Ingredient, LigneAchat, LigneCommande, LigneInventaire, Menu, OffreCarte, PortionCuisine, ProduitAchete, Recette};
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

final readonly class EditionCatalogue
{
    public function __construct(private EntityManagerInterface $em)
    {
    }

    public function verrouillerRecettes(): void
    {
        // Deux éditions A → B et B → A ne doivent pas valider chacune un graphe périmé.
        $this->em->getRepository(Recette::class)->verrouillerGraphe(LockMode::PESSIMISTIC_WRITE);
    }

    public function compositionEnService(Recette $recette): bool
    {
        if ($recette->getId() === null) {
            return false;
        }
        $portions = $this->em->getRepository(PortionCuisine::class)->findBy(['statut' => PortionCuisine::EN_COURS]);
        foreach ($portions as $portion) {
            if ($portion->plat->utilise($recette)) {
                return true;
            }
        }

        return false;
    }

    public function referenceUtilisee(object $objet): bool
    {
        if ($objet->getId() === null) {
            return false;
        }

        return match (true) {
            $objet instanceof OffreCarte => $this->em->getRepository(LigneCommande::class)->count(['offre' => $objet]) > 0,
            $objet instanceof Recette => $this->em->getRepository(ComposantRecette::class)->count(['base' => $objet]) > 0,
            $objet instanceof ProduitAchete => $this->em->getRepository(LigneAchat::class)->count(['produit' => $objet]) > 0,
            $objet instanceof Ingredient => $this->em->getRepository(ProduitAchete::class)->count(['ingredient' => $objet]) > 0
                || $this->em->getRepository(ComposantRecette::class)->count(['ingredient' => $objet]) > 0
                || $this->em->getRepository(LigneInventaire::class)->count(['ingredient' => $objet]) > 0,
            default => false,
        };
    }

    public function preparerPositions(Menu $menu): void
    {
        if ($menu->getId() === null) {
            return;
        }
        // MySQL contrôle UNIQUE(menu, position) à chaque UPDATE. Libérer les seules
        // positions déplacées/supprimées avant le flush permet aussi d'échanger deux étapes.
        $db = $this->em->getConnection();
        $origines = $db->fetchAllKeyValue('SELECT id, position FROM etape_menu WHERE menu_id = ? FOR UPDATE', [$menu->getId()]);
        $cibles = [];
        $occupees = array_fill_keys($origines, true);
        foreach ($menu->getEtapes() as $etape) {
            $occupees[$etape->position] = true;
            if ($etape->getId() !== null) {
                $cibles[$etape->getId()] = $etape->position;
            }
        }
        $libre = 1;
        foreach ($origines as $id => $position) {
            if (($cibles[$id] ?? null) === (int) $position) {
                continue;
            }
            while (isset($occupees[$libre])) {
                ++$libre;
            }
            $db->update('etape_menu', ['position' => $libre++], ['id' => $id]);
        }
    }
}
