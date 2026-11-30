<?php

declare(strict_types=1);

namespace App\Domain;

use App\Entity\{Commande, LigneCommande, Menu, OffreCarte, OptionMenu, PortionCuisine};
use App\Repository\RecetteRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\{EntityManagerInterface, Query};

final readonly class PriseCommande
{
    public function __construct(
        private EntityManagerInterface $em, private RecetteRepository $recettes, private CalculBesoins $calcul,
        private StockIngredients $stock, private DisponibiliteStock $disponibilite,
    ) {
    }

    /**
     * @param list<array{offre: OffreCarte, choix?: list<OptionMenu>, prixHtAttendu?: string}> $panier Une entrée par unité vendue.
     * @return list<PortionCuisine> Dans l'ordre des lignes, puis des étapes du menu.
     */
    public function envoyer(Commande $commande, array $panier, ?\DateTimeImmutable $date = null): array
    {
        return $this->em->getConnection()->transactional(function () use ($commande, $panier, $date): array {
            $this->recettes->verrouillerGraphe(LockMode::PESSIMISTIC_READ);
            if ($commande->getId() !== null) {
                $this->em->refresh($commande, LockMode::PESSIMISTIC_WRITE);
            }
            if ($panier === [] || $commande->etat !== 'OUVERTE' || !$commande->isCapaciteSuffisante()
                || !$commande->tableSalle || !$commande->serveur || $commande->couverts < 1) {
                throw new \DomainException('Une commande ouverte avec table, convives, serveur et panier non vide est nécessaire.');
            }
            $this->recettes->relireCompositions();
            $portions = [];
            $date ??= new \DateTimeImmutable();
            foreach ($panier as $article) {
                $offre = $article['offre'];
                $this->em->refresh($offre, LockMode::PESSIMISTIC_READ);
                if (isset($article['prixHtAttendu'])) {
                    $offre->verifierPrix($article['prixHtAttendu']);
                }
                $choix = $article['choix'] ?? [];
                if ($offre->menu !== null) {
                    $this->relireMenu($offre->menu);
                    $choix = $offre->menu->ordonnerChoix($choix);
                } elseif ($choix !== []) {
                    throw new \DomainException('Un plat à la carte ne prend pas d’option de menu.');
                }
                $ligne = new LigneCommande($commande, $offre);
                foreach ($choix ?: [null] as $option) {
                    $portion = new PortionCuisine($ligne, $option);
                    $portion->envoyeeLe = $date;
                    $portions[] = $portion;
                }
            }
            $besoins = $this->calcul->plats(array_column($portions, 'plat'));
            $this->stock->verrouiller(array_column($besoins, 'ingredient'));
            StockIngredients::exiger($besoins, $this->disponibilite->disponibles());
            $this->em->persist($commande);
            foreach ($portions as $portion) {
                $this->em->persist($portion->ligne);
                $this->em->persist($portion);
            }
            $this->em->flush();

            return $portions;
        });
    }

    private function relireMenu(Menu $menu): void
    {
        $this->em->refresh($menu, LockMode::PESSIMISTIC_READ);
        $this->em->createQuery('SELECT m, e, o FROM '.Menu::class.' m LEFT JOIN m.etapes e LEFT JOIN e.options o WHERE m = :menu')
            ->setParameter('menu', $menu)->setHint(Query::HINT_REFRESH, true)->getResult();
    }
}
