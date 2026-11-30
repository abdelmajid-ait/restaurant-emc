<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Domain\{InventairePhysique, PriseCommande, ServiceCuisine};
use App\Entity\{Commande, Ingredient, OffreCarte, TableSalle, Utilisateur};
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

final class SalleFixtures extends Fixture implements DependentFixtureInterface
{
    public function __construct(private readonly InventairePhysique $inventaires, private readonly PriseCommande $prise, private readonly ServiceCuisine $cuisine)
    {
    }

    public function getDependencies(): array
    {
        return [CarteFixtures::class];
    }

    public function load(ObjectManager $manager): void
    {
        $serveur = $this->getReference('serveur', Utilisateur::class);
        $services = [
            [1, 'yesterday 12:15', [['Formule midi', ['SERVI', 'SERVI']], ['Merlu à la tomate', ['SERVI']]]],
            [5, 'yesterday 19:30', [['Menu complet', ['SERVI', 'SERVI', 'SERVI']], ['Paleron braisé', ['SERVI']]]],
            [2, 'today 12:00', [['Menu complet', ['SERVI', 'PRET', 'EN_ATTENTE']], ['Quiche aux poireaux', ['EN_PREPARATION']]]],
            [6, 'today 12:20', [['Velouté de poireaux', ['EN_ATTENTE']], ['Salade du marché', ['PRET']]]],
        ];
        foreach ($services as [$numero, $horaire, $ventes]) {
            $commande = new Commande();
            $commande->tableSalle = $this->getReference('table.'.$numero, TableSalle::class);
            $commande->serveur = $serveur;
            $commande->couverts = count($ventes);
            $commande->ouverteLe = new \DateTimeImmutable($horaire);
            $panier = [];
            foreach ($ventes as [$nom]) {
                $offre = $this->getReference('offre.'.$nom, OffreCarte::class);
                $choix = [];
                foreach ($offre->menu?->getEtapes() ?? [] as $etape) {
                    $choix[] = $etape->getOptions()->first();
                }
                $panier[] = ['offre' => $offre, 'choix' => $choix];
            }
            $portions = $this->prise->envoyer($commande, $panier, $commande->ouverteLe->modify('+2 minutes'));
            $index = 0;
            $terminee = true;
            foreach ($ventes as [, $statuts]) {
                foreach ($statuts as $i => $statut) {
                    $portion = $portions[$index++];
                    $debut = $portion->envoyeeLe->modify('+'.(3 + 12 * $i).' minutes');
                    if ($statut !== 'EN_ATTENTE') {
                        $this->cuisine->passer($portion, 'EN_PREPARATION', $serveur, $debut);
                    }
                    if (in_array($statut, ['PRET', 'SERVI'], true)) {
                        $this->cuisine->passer($portion, 'PRET', $serveur, $debut->modify('+8 minutes'));
                    }
                    if ($statut === 'SERVI') {
                        $this->cuisine->passer($portion, 'SERVI', $serveur, $debut->modify('+10 minutes'));
                    } else {
                        $terminee = false;
                    }
                }
            }
            if ($terminee) {
                $commande->etat = 'CLOTUREE';
                $commande->clotureeLe = $commande->ouverteLe->modify('+1 hour');
            }
        }
        $manager->flush();
        $tomate = $this->getReference('ingredient.Tomate', Ingredient::class);
        $date = new \DateTimeImmutable('today 13:30');
        $inventaire = $this->inventaires->ouvrir($this->getReference('gerant', Utilisateur::class), [$tomate], $date);
        $ligne = $this->inventaires->lignes($inventaire)[$tomate->getId()];
        $this->inventaires->saisir($inventaire, [$tomate->getId() => bcsub($ligne->theorique, '35', 6)]);
        $this->inventaires->valider($inventaire, $date);
    }
}
