<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\{EtapeMenu, Menu, OffreCarte, Utilisateur};
use App\Tests\Support\CatalogueStock;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Form;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

abstract class ServiceWebTestCase extends WebTestCase
{
    use CatalogueStock;

    protected KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        // Conserver la même connexion et sa transaction de test pendant les allers-retours HTTP.
        $this->client->disableReboot();
        $this->preparerCatalogue();
    }

    protected function compte(string $role, ?string $motDePasse = null): Utilisateur
    {
        $compte = new Utilisateur();
        $compte->identifiant = 'web-'.bin2hex(random_bytes(5));
        $compte->role = $role;
        if ($motDePasse !== null) {
            $compte->setPassword(self::getContainer()->get(UserPasswordHasherInterface::class)->hashPassword($compte, $motDePasse));
        }
        $this->em->persist($compte);
        $this->em->flush();

        return $compte;
    }

    protected function menuDeuxEtapes(): OffreCarte
    {
        $biscuit = $this->plat('Biscuit test');
        $this->composer($biscuit, $this->farine, '2', 'g');
        $menu = new Menu();
        $menu->nom = 'Menu du service';
        $entree = new EtapeMenu();
        $entree->nom = 'Entrée';
        $entree->setPlats([$this->offre->plat, $biscuit]);
        $menu->addEtape($entree);
        $dessert = new EtapeMenu();
        $dessert->nom = 'Dessert';
        $dessert->position = 2;
        $dessert->setPlats([$biscuit]);
        $menu->addEtape($dessert);
        $this->em->persist($menu);
        $offre = $this->offre($menu);
        $this->em->flush();

        return $offre;
    }

    protected function formulaire(string $selecteur): Form
    {
        return $this->client->getCrawler()->filter($selecteur)->form();
    }
}
