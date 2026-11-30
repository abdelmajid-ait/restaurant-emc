<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Domain\ReceptionAchat;
use App\Entity\{Achat, Allergene, Fournisseur, Ingredient, LigneAchat, MentionAllergene, ProduitAchete, TableSalle, Unite, Utilisateur};
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class StockFixtures extends Fixture
{
    // Par référence : unité de stock, contenu du colis, seuil d’alerte, prix HT du colis en MAD.
    private const LIVRAISONS = [
        'Maraîchers du Souss' => [
            'Tomate' => ['g', '5000', '3500', '32'], 'Oignon' => ['g', '3000', '1000', '15'],
            'Carotte' => ['g', '2000', '900', '10'], 'Poireau' => ['g', '1000', '300', '12'],
            'Céleri' => ['g', '500', '150', '8'], 'Courgette' => ['g', '2000', '800', '16'],
            'Aubergine' => ['g', '2000', '600', '18'], 'Pomme de terre' => ['g', '5000', '2000', '25'],
            'Ail' => ['g', '500', '100', '14'], 'Persil' => ['g', '100', '40', '3'],
            'Coriandre' => ['g', '100', '40', '3'], 'Basilic' => ['g', '100', '30', '7'],
            'Salade' => ['g', '500', '200', '10'], 'Citron' => ['pièce', '12', '8', '18'],
            'Orange' => ['pièce', '20', '10', '30'], 'Pomme' => ['pièce', '12', '6', '36'],
            'Poire' => ['pièce', '12', '6', '42'], 'Champignon' => ['g', '500', '250', '20'],
        ],
        'Épicerie des remparts' => [
            'Farine' => ['g', '5000', '1500', '38'], 'Semoule' => ['g', '2000', '600', '20'],
            'Riz' => ['g', '2000', '600', '30'], 'Lentille' => ['g', '1000', '400', '20'],
            'Pois chiche' => ['g', '1000', '400', '23'], 'Sucre' => ['g', '2000', '500', '16'],
            'Chocolat noir' => ['g', '1000', '300', '110'], 'Amande' => ['g', '500', '150', '55'],
            'Noix' => ['g', '500', '150', '65'], 'Eau de source' => ['mL', '5000', '2000', '12'],
            'Sel' => ['g', '500', '100', '4'], 'Poivre' => ['g', '100', '25', '18'],
            'Cumin' => ['g', '100', '20', '10'], 'Paprika' => ['g', '100', '20', '9'],
            'Huile d’olive' => ['mL', '1000', '500', '90'], 'Vinaigre' => ['mL', '500', '150', '16'],
            'Moutarde' => ['g', '250', '75', '18'], 'Vanille' => ['mL', '100', '15', '65'],
            'Fécule' => ['g', '500', '150', '12'],
        ],
        'Coopérative laitière Atlas' => [
            'Lait' => ['mL', '1000', '1000', '9'], 'Crème' => ['mL', '1000', '500', '42'],
            'Beurre' => ['g', '500', '200', '38'], 'Fromage frais' => ['g', '500', '180', '28'],
            'Parmesan' => ['g', '500', '150', '85'], 'Yaourt' => ['g', '1000', '300', '22'],
            'Œuf' => ['pièce', '30', '18', '45'],
        ],
        'Halles fraîches d’Agadir' => [
            'Poulet' => ['g', '2000', '900', '105'], 'Paleron' => ['g', '2000', '900', '210'],
            'Os de veau' => ['g', '2000', '800', '46'], 'Merlu' => ['g', '2000', '800', '180'],
            'Sardine' => ['g', '2000', '900', '48'], 'Crevette' => ['g', '1000', '400', '105'],
        ],
    ];

    public function __construct(
        private readonly UserPasswordHasherInterface $hasher,
        private readonly ReceptionAchat $reception,
        #[Autowire('%env(default::DEMO_PASSWORD)%')] private readonly ?string $motDePasse,
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        if (strlen($this->motDePasse ?? '') < 12) {
            throw new \RuntimeException('Renseigner DEMO_PASSWORD (12 caractères minimum) dans .env.local avant de charger les fixtures.');
        }
        foreach (Utilisateur::ROLES as $role) {
            $user = new Utilisateur();
            $user->identifiant = strtolower(substr($role, 5));
            $user->role = $role;
            $user->setPassword($this->hasher->hashPassword($user, $this->motDePasse));
            $manager->persist($user);
            $this->addReference($user->identifiant, $user);
        }
        foreach ([2, 2, 2, 2, 4, 4, 4, 4, 6, 6, 8, 8, 8] as $i => $places) {
            $table = new TableSalle();
            $table->numero = $i + 1;
            $table->capacite = $places;
            $manager->persist($table);
            $this->addReference('table.'.$table->numero, $table);
        }
        foreach (['g' => ['MASSE', '1'], 'kg' => ['MASSE', '1000'], 'mL' => ['VOLUME', '1'], 'L' => ['VOLUME', '1000'], 'pièce' => ['NOMBRE', '1'], 'portion' => ['PORTION', '1']] as $symbole => [$dimension, $facteur]) {
            $unite = new Unite();
            $unite->symbole = $symbole;
            $unite->dimension = $dimension;
            $unite->facteur = $facteur;
            $manager->persist($unite);
            $this->addReference('unite.'.$symbole, $unite);
        }

        $gerant = $this->getReference('gerant', Utilisateur::class);
        $livraisons = [];
        $date = new \DateTimeImmutable('today -4 days 07:00');
        foreach (self::LIVRAISONS as $nom => $catalogue) {
            $numero = count($livraisons) + 1;
            $fournisseur = new Fournisseur();
            $fournisseur->nom = $nom;
            $fournisseur->contact = 'commandes-'.$numero.'@example.test';
            $manager->persist($fournisseur);
            $achat = new Achat();
            $achat->fournisseur = $fournisseur;
            $achat->reference = 'BL-'.$date->format('Ymd').'-0'.$numero;
            $achat->dateReception = $date;
            foreach ($catalogue as $matiere => [$symbole, $contenu, $seuil, $prix]) {
                $ingredient = new Ingredient();
                $ingredient->nom = $matiere;
                $ingredient->seuil = $seuil;
                $ingredient->uniteStock = $this->getReference('unite.'.$symbole, Unite::class);
                $manager->persist($ingredient);
                $this->addReference('ingredient.'.$matiere, $ingredient);
                $produit = new ProduitAchete();
                $produit->nom = $matiere.' · '.$contenu.' '.$symbole;
                $produit->ingredient = $ingredient;
                $produit->contenu = $contenu;
                $manager->persist($produit);
                $this->addReference('produit.'.$matiere, $produit);
                $ligne = new LigneAchat();
                $ligne->produit = $produit;
                $ligne->quantiteLivree = '6';
                $ligne->montantHt = bcmul($prix, $ligne->quantiteLivree, 2);
                $achat->addLigne($ligne);
            }
            $manager->persist($achat);
            $livraisons[] = $achat;
        }
        $this->mentions($manager, $gerant, $date);
        $manager->flush();
        foreach ($livraisons as $achat) {
            $this->reception->valider($achat, $gerant);
        }
    }

    private function mentions(ObjectManager $manager, Utilisateur $gerant, \DateTimeImmutable $date): void
    {
        $mentions = ['Lait' => ['Lait', 'Beurre', 'Crème', 'Yaourt', 'Fromage frais', 'Parmesan'], 'Gluten' => ['Farine', 'Semoule'], 'Œufs' => ['Œuf'], 'Fruits à coque' => ['Noix', 'Amande'], 'Poisson' => ['Merlu', 'Sardine'], 'Moutarde' => ['Moutarde'], 'Crustacés' => ['Crevette']];
        foreach (Allergene::TAXONOMIE_OFF as $nom) {
            $allergene = $manager->getRepository(Allergene::class)->findOneBy(['code' => $nom]);
            if ($allergene === null) {
                $allergene = new Allergene();
                $allergene->nom = $allergene->code = $nom;
                $manager->persist($allergene);
            }
            foreach ($mentions[$nom] ?? [] as $matiere) {
                $produit = $this->getReference('produit.'.$matiere, ProduitAchete::class);
                $produit->etatAllergenes = 'VERIFIE';
                $produit->sourceAllergenes = 'Étiquette de démonstration';
                $produit->validateur = $gerant;
                $produit->verifieLe = $date;
                $mention = new MentionAllergene();
                $mention->produit = $produit;
                $mention->allergene = $allergene;
                $mention->mentionVerifiee = $mention->mention;
                $manager->persist($mention);
            }
        }
        // EAN de démonstration à diffusion restreinte ; les produits frais gardent un code nul.
        $this->getReference('produit.Farine', ProduitAchete::class)->ean = '2000000000015';
    }
}
