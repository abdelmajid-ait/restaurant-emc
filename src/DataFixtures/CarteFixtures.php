<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\{Carte, ComposantRecette, EtapeMenu, Ingredient, Menu, OffreCarte, Recette, Unite};
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

final class CarteFixtures extends Fixture implements DependentFixtureInterface
{
    private const BASES = [
        'Sauce tomate maison' => ['1000', 'mL', ['Tomate' => ['1.2', 'kg'], 'Oignon' => '100', 'Ail' => '8', 'Basilic' => '6', 'Huile d’olive' => '30', 'Sel' => '3']],
        'Fond de veau' => ['1000', 'mL', ['Os de veau' => '700', 'Carotte' => '100', 'Poireau' => '70', 'Céleri' => '45', 'Eau de source' => ['1.6', 'L']]],
        'Pâte brisée' => ['1000', 'g', ['Farine' => '550', 'Beurre' => '275', 'Eau de source' => '170', 'Sel' => '5']],
        'Vinaigrette' => ['250', 'mL', ['Huile d’olive' => '170', 'Vinaigre' => '65', 'Moutarde' => '14', 'Sel' => '1']],
        'Crème pâtissière' => ['1000', 'g', ['Lait' => '800', 'Œuf' => '4', 'Sucre' => '100', 'Fécule' => '50', 'Vanille' => '4']],
    ];

    // Une fiche par portion. Les bases sont indiquées par leur nom, comme en cuisine.
    private const PLATS = [
        'Salade du marché' => ['ENTREE', '32', ['Salade' => '65', 'Tomate' => '90', 'Vinaigrette' => '20']],
        'Velouté de poireaux' => ['ENTREE', '36', ['Poireau' => '85', 'Pomme de terre' => '60', 'Fond de veau' => '180', 'Crème' => '15']],
        'Sardines marinées' => ['ENTREE', '42', ['Sardine' => '100', 'Citron' => '0.25', 'Coriandre' => '4', 'Huile d’olive' => '8']],
        'Zaalouk au cumin' => ['ENTREE', '30', ['Aubergine' => '130', 'Sauce tomate maison' => '65', 'Cumin' => '1', 'Paprika' => '1']],
        'Lentilles aux noix' => ['ENTREE', '38', ['Lentille' => '55', 'Noix' => '12', 'Persil' => '3', 'Vinaigrette' => '18']],
        'Tarte fine au fromage' => ['ENTREE', '40', ['Pâte brisée' => '55', 'Fromage frais' => '45', 'Tomate' => '40', 'Basilic' => '2']],
        'Merlu à la tomate' => ['PRINCIPAL', '95', ['Merlu' => '180', 'Sauce tomate maison' => '80', 'Riz' => '60', 'Citron' => '0.25']],
        'Paleron braisé' => ['PRINCIPAL', '110', ['Paleron' => '200', 'Fond de veau' => '150', 'Carotte' => '80', 'Oignon' => '30']],
        'Poulet citron et semoule' => ['PRINCIPAL', '78', ['Poulet' => '180', 'Citron' => '0.5', 'Semoule' => '65', 'Coriandre' => '5']],
        'Risotto aux champignons' => ['PRINCIPAL', '72', ['Riz' => '75', 'Champignon' => '80', 'Fond de veau' => '190', 'Parmesan' => '15', 'Beurre' => '8']],
        'Couscous de légumes' => ['PRINCIPAL', '65', ['Semoule' => '75', 'Courgette' => '80', 'Carotte' => '60', 'Pois chiche' => '35', 'Sauce tomate maison' => '80']],
        'Crevettes à l’ail' => ['PRINCIPAL', '105', ['Crevette' => '150', 'Ail' => '5', 'Huile d’olive' => '12', 'Riz' => '60', 'Persil' => '4']],
        'Sardines et pommes grenaille' => ['PRINCIPAL', '58', ['Sardine' => '175', 'Pomme de terre' => '140', 'Vinaigrette' => '18', 'Persil' => '3']],
        'Quiche aux poireaux' => ['PRINCIPAL', '62', ['Pâte brisée' => '90', 'Poireau' => '80', 'Œuf' => '1', 'Crème' => '35', 'Poivre' => '0.5']],
        'Tarte aux pommes' => ['DESSERT', '36', ['Pâte brisée' => '50', 'Crème pâtissière' => '45', 'Pomme' => '0.75']],
        'Poire au chocolat' => ['DESSERT', '38', ['Poire' => '1', 'Chocolat noir' => '25', 'Crème' => '15']],
        'Orange à la vanille' => ['DESSERT', '28', ['Orange' => '1.5', 'Vanille' => '1', 'Amande' => '8']],
        'Verrine amande et crème' => ['DESSERT', '32', ['Crème pâtissière' => '80', 'Amande' => '12', 'Yaourt' => '30']],
        'Fondant au chocolat' => ['DESSERT', '42', ['Chocolat noir' => '40', 'Beurre' => '22', 'Œuf' => '0.5', 'Farine' => '10', 'Sucre' => '15']],
        'Yaourt aux noix' => ['DESSERT', '26', ['Yaourt' => '100', 'Noix' => '12', 'Sucre' => '6']],
    ];

    public function getDependencies(): array
    {
        return [StockFixtures::class];
    }

    public function load(ObjectManager $manager): void
    {
        $carte = new Carte();
        $carte->nom = 'Carte de saison du Souss';
        $carte->debut = new \DateTimeImmutable('today -1 week');
        $manager->persist($carte);
        foreach (self::BASES as $nom => [$rendement, $unite, $composition]) {
            $this->recette($manager, $nom, null, $rendement, $unite, $composition);
        }
        foreach (self::PLATS as $nom => [$categorie, $prix, $composition]) {
            $plat = $this->recette($manager, $nom, $categorie, '1', 'portion', $composition);
            $this->offre($manager, $carte, $plat, $prix);
        }
        $entrees = ['Salade du marché', 'Zaalouk au cumin', 'Lentilles aux noix'];
        $principaux = ['Poulet citron et semoule', 'Merlu à la tomate', 'Couscous de légumes'];
        $desserts = ['Tarte aux pommes', 'Orange à la vanille', 'Verrine amande et crème'];
        $formules = [
            'Formule midi' => ['89', [['Entrée', 1, $entrees], ['Plat', 2, $principaux]]],
            'Menu complet' => ['120', [['Entrée', 1, $entrees], ['Plat', 2, $principaux], ['Dessert', 1, $desserts]]],
        ];
        foreach ($formules as $nom => [$prix, $etapes]) {
            $menu = new Menu();
            $menu->nom = $nom;
            foreach ($etapes as $i => [$libelle, $poids, $choix]) {
                $etape = new EtapeMenu();
                $etape->nom = $libelle;
                $etape->position = $i + 1;
                $etape->poids = $poids;
                $etape->setPlats(array_map(fn (string $p): Recette => $this->getReference('recette.'.$p, Recette::class), $choix));
                $menu->addEtape($etape);
            }
            $manager->persist($menu);
            $this->offre($manager, $carte, $menu, $prix);
        }
        $manager->flush();
    }

    private function recette(ObjectManager $manager, string $nom, ?string $categorie, string $rendement, string $unite, array $composition): Recette
    {
        $recette = new Recette();
        $recette->nom = $nom;
        $recette->type = $categorie === null ? 'BASE' : 'PLAT';
        $recette->categorie = $categorie;
        $recette->rendement = $rendement;
        $recette->unite = $this->getReference('unite.'.$unite, Unite::class);
        foreach ($composition as $cible => $mesure) {
            $composant = new ComposantRecette();
            if (isset(self::BASES[$cible])) {
                $composant->base = $this->getReference('recette.'.$cible, Recette::class);
                $composant->unite = $composant->base->unite;
            } else {
                $composant->ingredient = $this->getReference('ingredient.'.$cible, Ingredient::class);
                $composant->unite = $composant->ingredient->uniteStock;
            }
            if (is_array($mesure)) {
                [$composant->quantite, $symbole] = $mesure;
                $composant->unite = $this->getReference('unite.'.$symbole, Unite::class);
            } else {
                $composant->quantite = $mesure;
            }
            $recette->addComposant($composant);
        }
        $manager->persist($recette);
        $this->addReference('recette.'.$nom, $recette);

        return $recette;
    }

    private function offre(ObjectManager $manager, Carte $carte, Menu|Recette $article, string $prix): void
    {
        $offre = new OffreCarte();
        $offre->carte = $carte;
        $offre->prixHt = $prix;
        if ($article instanceof Menu) {
            $offre->menu = $article;
        } else {
            $offre->plat = $article;
        }
        $manager->persist($offre);
        $this->addReference('offre.'.$article->nom, $offre);
    }
}
