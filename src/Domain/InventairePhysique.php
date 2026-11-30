<?php

declare(strict_types=1);

namespace App\Domain;

use App\Entity\{Ingredient, Inventaire, LigneInventaire, MouvementStock, Utilisateur};
use App\Repository\MouvementStockRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\{EntityManagerInterface, Query};

final readonly class InventairePhysique
{
    public function __construct(private EntityManagerInterface $em, private StockIngredients $stock, private MouvementStockRepository $journal)
    {
    }

    /** @param list<Ingredient> $ingredients */
    public function ouvrir(Utilisateur $responsable, array $ingredients, ?\DateTimeImmutable $date = null): Inventaire
    {
        if ($ingredients === []) {
            throw new \DomainException('Sélectionner au moins un ingrédient à compter.');
        }
        return $this->em->getConnection()->transactional(function () use ($responsable, $ingredients, $date): Inventaire {
            $inventaire = new Inventaire();
            $inventaire->responsable = $responsable;
            $lignes = [];
            foreach ($ingredients as $ingredient) {
                if (isset($lignes[$ingredient->getId()])) {
                    throw new \DomainException('Ingrédient en double dans le comptage.');
                }
                $ligne = new LigneInventaire();
                $ligne->inventaire = $inventaire;
                $ligne->ingredient = $ingredient;
                $lignes[$ingredient->getId()] = $ligne;
            }
            $this->photographier($inventaire, $lignes, $date);
            $this->em->persist($inventaire);
            foreach ($lignes as $ligne) {
                $this->em->persist($ligne);
            }
            $this->em->flush();

            return $inventaire;
        });
    }

    /** @param array<int, string> $quantites Quantités comptées par ID d'ingrédient, dans l'unité de stock. */
    public function saisir(Inventaire $inventaire, array $quantites): void
    {
        $this->em->getConnection()->transactional(function () use ($inventaire, $quantites): void {
            $this->verrouillerBrouillon($inventaire);
            $lignes = $this->lignes($inventaire);
            if ($quantites === [] || array_diff_key($quantites, $lignes) !== []) {
                throw new \DomainException('Saisir les quantités des ingrédients de cet inventaire.');
            }
            foreach ($quantites as $quantite) {
                Decimal::verifierQuantite($quantite, zeroPermis: true);
            }
            foreach ($quantites as $id => $quantite) {
                $lignes[$id]->comptee = $quantite;
            }
            $this->em->flush();
        });
    }

    public function recompter(Inventaire $inventaire): void
    {
        $this->em->getConnection()->transactional(function () use ($inventaire): void {
            $this->verrouillerBrouillon($inventaire);
            $this->photographier($inventaire, $this->lignes($inventaire));
            $this->em->flush();
        });
    }

    public function valider(Inventaire $inventaire, ?\DateTimeImmutable $date = null): void
    {
        $this->em->getConnection()->transactional(function () use ($inventaire, $date): void {
            $this->em->refresh($inventaire, LockMode::PESSIMISTIC_WRITE);
            if ($inventaire->etat === 'VALIDE') {
                return;
            }
            $lignes = $this->lignes($inventaire);
            if ($lignes === []) {
                throw new \DomainException('Inventaire vide.');
            }
            $this->stock->verrouiller(array_column($lignes, 'ingredient'));
            $date ??= new \DateTimeImmutable();
            $ajustements = [];
            foreach ($lignes as $ligne) {
                $etat = $this->journal->etatComptage($ligne->ingredient);
                if ($etat['dernier'] !== $ligne->dernierMouvementId || bccomp($etat['theorique'], $ligne->theorique, 6) !== 0) {
                    throw new \DomainException('Comptage périmé pour '.$ligne->ingredient->nom.' : recompter avant validation.');
                }
                $ecart = $ligne->ecart() ?? throw new \DomainException('Quantité non saisie : '.$ligne->ingredient->nom.'.');
                if (bccomp($ecart, '0', 6) !== 0) {
                    $mouvement = MouvementStock::auCump(MouvementStock::AJUSTEMENT_INVENTAIRE, $ligne->ingredient, $ecart, $inventaire->responsable, $date);
                    $mouvement->ligneInventaire = $ligne;
                    $ajustements[] = $mouvement;
                }
            }
            foreach ($ajustements as $mouvement) {
                $this->em->persist($mouvement);
            }
            $inventaire->etat = 'VALIDE';
            $this->em->flush();
        });
    }

    /** @return array<int, LigneInventaire> Indexées par ingrédient. */
    public function lignes(Inventaire $inventaire): array
    {
        $lignes = $this->em->createQuery('SELECT l FROM '.LigneInventaire::class.' l WHERE l.inventaire = :inventaire ORDER BY l.ingredient')
            ->setParameter('inventaire', $inventaire)->setHint(Query::HINT_REFRESH, true)->getResult();
        $parIngredient = [];
        foreach ($lignes as $ligne) {
            $parIngredient[$ligne->ingredient->getId()] = $ligne;
        }

        return $parIngredient;
    }

    private function photographier(Inventaire $inventaire, array $lignes, ?\DateTimeImmutable $date = null): void
    {
        $this->stock->verrouiller(array_column($lignes, 'ingredient'));
        $inventaire->compteLe = $date ?? new \DateTimeImmutable();
        foreach ($lignes as $ligne) {
            $etat = $this->journal->etatComptage($ligne->ingredient);
            $ligne->theorique = $etat['theorique'];
            $ligne->dernierMouvementId = $etat['dernier'];
            $ligne->comptee = null;
        }
    }

    private function verrouillerBrouillon(Inventaire $inventaire): void
    {
        $this->em->refresh($inventaire, LockMode::PESSIMISTIC_WRITE);
        if ($inventaire->etat !== 'BROUILLON') {
            throw new \DomainException('Le comptage est déjà validé.');
        }
    }
}
