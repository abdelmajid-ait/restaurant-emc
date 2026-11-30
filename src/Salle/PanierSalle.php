<?php

declare(strict_types=1);

namespace App\Salle;

use App\Domain\{CalculBesoins, DisponibiliteStock, StockIngredients};
use App\Entity\{Commande, OffreCarte, OptionMenu};
use App\Repository\OffreCarteRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\RequestStack;

final readonly class PanierSalle
{
    public function __construct(
        private RequestStack $requete, private EntityManagerInterface $em, private OffreCarteRepository $carte,
        private CalculBesoins $calcul, private DisponibiliteStock $stock,
    ) {
    }

    /** Le brouillon est propre à la session et à la commande ; aucune entité Doctrine en session. */
    public function lignes(Commande $commande): array
    {
        return $this->requete->getSession()->get('panier.'.$commande->getId(), []);
    }

    public function ajouter(Commande $commande, int $idOffre, array $choix): void
    {
        if ($commande->etat !== 'OUVERTE') {
            throw new \DomainException('Cette commande n’est plus ouverte.');
        }
        $offres = $this->carte->enVente();
        $lignes = $this->lignes($commande);
        $cle = bin2hex(random_bytes(8));
        $lignes[$cle] = ['offre' => $idOffre, 'choix' => $choix];
        $articles = $this->articles($lignes, $offres);
        $this->stockRestant($articles, $this->stock->disponibles());

        $article = $articles[$cle];
        $lignes[$cle]['libelle'] = (string) $article['offre'];
        $lignes[$cle]['plats'] = array_map(static fn (OptionMenu $o): string => $o->plat->nom, $article['choix']);
        $lignes[$cle]['vente'] = $article['venteAttendue'];
        $this->requete->getSession()->set('panier.'.$commande->getId(), $lignes);
    }

    public function retirer(Commande $commande, string $cle): void
    {
        $lignes = $this->lignes($commande);
        unset($lignes[$cle]);
        $this->requete->getSession()->set('panier.'.$commande->getId(), $lignes);
    }

    public function vider(Commande $commande): void
    {
        $this->requete->getSession()->remove('panier.'.$commande->getId());
    }

    /** @param array<int, OffreCarte> $offres */
    public function articles(array $lignes, array $offres): array
    {
        $articles = [];
        foreach ($lignes as $cle => $ligne) {
            $offre = $offres[$ligne['offre']] ?? throw new \DomainException('Une offre n’est plus à la carte. Retirez-la du panier.');
            $vente = $ligne['vente'] ?? $offre->conditionsVente();
            $offre->verifierVente($vente);
            if (!$offre->menu && $ligne['choix'] !== []) {
                throw new \DomainException('Un plat à la carte ne prend pas d’option de menu.');
            }
            $options = [];
            foreach ($ligne['choix'] as $id) {
                $id = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                $option = $id ? $this->em->find(OptionMenu::class, $id) : null;
                $options[] = $option ?? throw new \DomainException('Choix de menu inconnu.');
            }
            $articles[$cle] = ['offre' => $offre, 'choix' => $offre->menu?->ordonnerChoix($options) ?? [], 'venteAttendue' => $vente];
        }

        return $articles;
    }

    public function stockRestant(array $articles, array $disponibles): array
    {
        $plats = [];
        foreach ($articles as $article) {
            if ($article['offre']->plat) {
                $plats[] = $article['offre']->plat;
            } else {
                array_push($plats, ...array_column($article['choix'], 'plat'));
            }
        }
        $besoins = $this->calcul->plats($plats);
        StockIngredients::exiger($besoins, $disponibles);
        foreach ($besoins as ['ingredient' => $ingredient, 'quantite' => $quantite]) {
            $id = $ingredient->getId();
            $disponibles[$id] = bcsub($disponibles[$id], $quantite, 6);
        }

        return $disponibles;
    }
}
