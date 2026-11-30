<?php

declare(strict_types=1);

namespace App\Domain;

use App\Entity\Achat;
use App\Entity\MouvementStock;
use App\Entity\Utilisateur;
use App\Repository\MouvementStockRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\{EntityManagerInterface, Query};

final readonly class ReceptionAchat
{
    public function __construct(private EntityManagerInterface $em, private MouvementStockRepository $journal, private StockIngredients $stockIngredients)
    {
    }

    public function valider(Achat $achat, Utilisateur $auteur): void
    {
        $this->em->wrapInTransaction(function () use ($achat, $auteur): void {
            $this->em->refresh($achat, LockMode::PESSIMISTIC_WRITE);
            if ($achat->etat === 'VALIDE') {
                return;
            }
            $this->em->createQuery('SELECT a, l, p FROM '.Achat::class.' a LEFT JOIN a.lignes l LEFT JOIN l.produit p WHERE a = :achat')
                ->setParameter('achat', $achat)->setHint(Query::HINT_REFRESH, true)->getResult();
            if ($achat->getLignes()->isEmpty()) {
                throw new \DomainException('La réception doit contenir au moins un produit.');
            }

            $groupes = [];
            foreach ($achat->getLignes() as $ligne) {
                $groupes[$ligne->produit->ingredient->getId()][] = $ligne;
            }
            $this->stockIngredients->verrouiller(array_map(static fn (array $lignes) => $lignes[0]->produit->ingredient, $groupes));
            foreach ($groupes as $lignes) {
                $ingredient = $lignes[0]->produit->ingredient;
                $stock = $this->journal->solde($ingredient);
                $valeur = bcmul($stock, $ingredient->cump, 12);
                foreach ($lignes as $ligne) {
                    $quantite = bcmul($ligne->quantiteLivree, $ligne->produit->contenu, 6);
                    if (bccomp($quantite, '0', 6) <= 0) {
                        throw new \DomainException('La quantité reçue doit être positive dans l’unité de stock.');
                    }
                    $ligne->quantiteStock = $quantite;
                    $stock = bcadd($stock, $quantite, 6);
                    $valeur = bcadd($valeur, $ligne->montantHt, 12);
                    $entree = new MouvementStock();
                    $entree->type = 'RECEPTION';
                    $entree->ingredient = $ingredient;
                    $entree->auteur = $auteur;
                    $entree->date = $achat->dateReception;
                    $entree->ligneAchat = $ligne;
                    $entree->quantite = $quantite;
                    $entree->coutUnitaireHt = bcdiv($ligne->montantHt, $quantite, 6);
                    $this->em->persist($entree);
                }
                $ingredient->cump = bcdiv($valeur, $stock, 6);
            }
            $achat->etat = 'VALIDE';
        });
    }
}
