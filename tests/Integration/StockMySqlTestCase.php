<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Domain\{DisponibiliteStock, EnregistrementPerte, InventairePhysique, PriseCommande, ReceptionAchat, ServiceCuisine};
use App\Entity\{Achat, Carte, Commande, ComposantRecette, Fournisseur, Ingredient, LigneAchat, Menu, MouvementStock, OffreCarte, PortionCuisine, ProduitAchete, Recette, TableSalle, Unite, Utilisateur};
use App\Repository\MouvementStockRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

abstract class StockMySqlTestCase extends KernelTestCase
{
    protected EntityManagerInterface $em;
    protected PriseCommande $prise;
    protected ServiceCuisine $cuisine;
    protected DisponibiliteStock $dispo;
    protected InventairePhysique $inventaires;
    protected EnregistrementPerte $pertes;
    protected MouvementStockRepository $journal;
    protected Utilisateur $auteur;
    protected Commande $commande;
    protected Ingredient $beurre;
    protected Ingredient $farine;
    protected Recette $base;
    protected OffreCarte $offre;
    protected Carte $carte;
    protected Achat $livraisonInitiale;
    protected array $nouvellesUnites = [];
    private Fournisseur $fournisseur;
    private array $unites = [];

    protected function setUp(): void
    {
        self::bootKernel();
        $services = self::getContainer();
        $this->em = $services->get(EntityManagerInterface::class);
        $this->em->getConnection()->beginTransaction();
        $this->prise = $services->get(PriseCommande::class);
        $this->cuisine = $services->get(ServiceCuisine::class);
        $this->dispo = $services->get(DisponibiliteStock::class);
        $this->inventaires = $services->get(InventairePhysique::class);
        $this->pertes = $services->get(EnregistrementPerte::class);
        $this->journal = $this->em->getRepository(MouvementStock::class);

        foreach (['g' => ['MASSE', '1'], 'kg' => ['MASSE', '1000'], 'L' => ['VOLUME', '1000'], 'mL' => ['VOLUME', '1'], 'portion' => ['PORTION', '1']] as $symbole => [$dimension, $facteur]) {
            $unite = $this->em->getRepository(Unite::class)->findOneBy(['symbole' => $symbole]);
            if (!$unite) {
                $unite = new Unite();
                $unite->symbole = $symbole;
                $unite->dimension = $dimension;
                $unite->facteur = $facteur;
                $this->em->persist($unite);
                $this->nouvellesUnites[] = $unite;
            }
            $this->unites[$symbole] = $unite;
        }
        $this->auteur = new Utilisateur();
        $this->auteur->identifiant = 'stock-'.bin2hex(random_bytes(6));
        $this->em->persist($this->auteur);
        $table = new TableSalle();
        $table->numero = 1 + (int) $this->em->getConnection()->fetchOne('SELECT MAX(numero) FROM table_salle');
        $table->capacite = 2;
        $this->em->persist($table);
        $this->commande = new Commande();
        $this->commande->tableSalle = $table;
        $this->commande->serveur = $this->auteur;
        $this->fournisseur = new Fournisseur();
        $this->fournisseur->nom = 'Laiterie test';
        $this->em->persist($this->fournisseur);
        $this->carte = new Carte();
        $this->carte->nom = 'Carte test';
        $this->em->persist($this->carte);
        $this->beurre = $this->ingredient('Beurre test');
        $this->farine = $this->ingredient('Farine test');
        $this->base = new Recette();
        $this->base->nom = 'Sauce test';
        $this->base->type = 'BASE';
        $this->base->unite = $this->unites['L'];
        $this->composer($this->base, $this->beurre, '0.080', 'kg');
        $this->composer($this->base, $this->farine, '40', 'g');
        $this->em->persist($this->base);
        $plat = $this->plat('Plat en sauce');
        $this->composer($plat, $this->base, '50', 'mL');
        $this->composer($plat, $this->beurre, '1', 'g');
        $this->offre = $this->offre($plat);
        $this->em->flush();
        $this->livraisonInitiale = $this->recevoir([[$this->beurre, '10', '20'], [$this->farine, '10', '5']]);
    }

    protected function tearDown(): void
    {
        if (isset($this->em) && $this->em->getConnection()->isTransactionActive()) {
            $this->em->getConnection()->rollBack();
        }
        parent::tearDown();
    }

    protected function ingredient(string $nom): Ingredient
    {
        $ingredient = new Ingredient();
        $ingredient->nom = $nom;
        $ingredient->uniteStock = $this->unites['g'];
        $this->em->persist($ingredient);

        return $ingredient;
    }

    protected function plat(string $nom): Recette
    {
        $plat = new Recette();
        $plat->nom = $nom;
        $plat->categorie = 'PRINCIPAL';
        $plat->unite = $this->unites['portion'];
        $this->em->persist($plat);

        return $plat;
    }

    protected function composer(Recette $recette, Recette|Ingredient $cible, string $quantite, string $symbole): void
    {
        $ligne = new ComposantRecette();
        $ligne->quantite = $quantite;
        $ligne->unite = $this->unites[$symbole];
        if ($cible instanceof Ingredient) {
            $ligne->ingredient = $cible;
        } else {
            $ligne->base = $cible;
        }
        $recette->addComposant($ligne);
    }

    protected function offre(Recette|Menu $article): OffreCarte
    {
        $offre = new OffreCarte();
        $offre->carte = $this->carte;
        $offre->prixHt = '19.99';
        if ($article instanceof Menu) {
            $offre->menu = $article;
        } else {
            $offre->plat = $article;
        }
        $this->em->persist($offre);

        return $offre;
    }

    protected function recevoir(array $lignes): Achat
    {
        $achat = new Achat();
        $achat->fournisseur = $this->fournisseur;
        $achat->reference = bin2hex(random_bytes(6));
        foreach ($lignes as [$ingredient, $quantite, $montant]) {
            $produit = new ProduitAchete();
            $produit->nom = $ingredient->nom;
            $produit->contenu = '1';
            $produit->ingredient = $ingredient;
            $this->em->persist($produit);
            $ligne = new LigneAchat();
            $ligne->produit = $produit;
            $ligne->quantiteLivree = $quantite;
            $ligne->montantHt = $montant;
            $achat->addLigne($ligne);
        }
        $this->em->persist($achat);
        $this->em->flush();
        self::getContainer()->get(ReceptionAchat::class)->valider($achat, $this->auteur);

        return $achat;
    }

    protected function prete(PortionCuisine $portion): void
    {
        $this->cuisine->passer($portion, 'EN_PREPARATION', $this->auteur);
        $this->cuisine->passer($portion, 'PRET', $this->auteur);
    }

    protected function refuser(callable $operation, string $message): void
    {
        try {
            $operation();
            self::fail('Un refus métier était attendu.');
        } catch (\DomainException $erreur) {
            self::assertStringContainsString($message, $erreur->getMessage());
        }
    }
}
