<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use PHPUnit\Framework\Attributes\DataProvider;

final class AccesWebTest extends ServiceWebTestCase
{
    public static function roles(): iterable
    {
        yield 'serveur' => ['ROLE_SERVEUR', '/salle', ['/salle'], ['/cuisine', '/admin', '/tableau-de-bord']];
        yield 'cuisine' => ['ROLE_CUISINE', '/cuisine', ['/cuisine'], ['/salle', '/admin', '/tableau-de-bord']];
        yield 'gérant' => ['ROLE_GERANT', '/admin', ['/admin', '/salle', '/cuisine', '/tableau-de-bord'], []];
    }

    #[DataProvider('roles')]
    public function testConnexionEspacesEtRefusCoteServeur(string $role, string $accueil, array $admis, array $interdits): void
    {
        $compte = $this->compte($role, 'Service-de-test');
        $this->client->followRedirects();
        $this->client->request('GET', '/');
        self::assertRouteSame('connexion');
        $this->client->submitForm('Se connecter', ['_username' => $compte->identifiant, '_password' => 'Service-de-test']);
        self::assertResponseIsSuccessful();
        self::assertSame($accueil, $this->client->getRequest()->getPathInfo());
        foreach ($admis as $url) {
            self::assertSelectorExists('nav.espaces a[href="'.$url.'"]');
        }
        foreach ($interdits as $url) {
            self::assertSelectorNotExists('nav.espaces a[href="'.$url.'"]');
        }
        foreach ($admis as $url) {
            $this->client->request('GET', $url);
            self::assertResponseIsSuccessful();
        }
        foreach ($interdits as $url) {
            $this->client->request('GET', $url);
            self::assertResponseStatusCodeSame(403);
        }
        if ($role !== 'ROLE_GERANT') {
            $this->client->request('POST', '/admin/receptions/'.$this->livraisonInitiale->getId().'/valider');
            self::assertResponseStatusCodeSame(403);
        }
        if ($role === 'ROLE_SERVEUR') {
            $this->client->request('POST', '/cuisine/portions/1/SERVI');
            self::assertResponseStatusCodeSame(403);
        }
        if ($role === 'ROLE_CUISINE') {
            $this->client->request('POST', '/salle/tables/'.$this->commande->tableSalle->getId().'/ouvrir', ['couverts' => '1']);
            self::assertResponseStatusCodeSame(403);
            $this->client->request('POST', '/salle/commandes/1/envoyer');
            self::assertResponseStatusCodeSame(403);
        }
        $this->client->request('GET', $accueil);
        $this->client->submitForm('Déconnexion');
        self::assertRouteSame('connexion');
        $this->client->request('GET', $accueil);
        self::assertRouteSame('connexion');
    }

    public function testAnonymeDoitSeConnecterEtLesEcrituresExigentUnJeton(): void
    {
        foreach (['/salle', '/cuisine', '/admin', '/tableau-de-bord'] as $url) {
            $this->client->request('GET', $url);
            self::assertResponseRedirects('/connexion');
        }
        $this->client->loginUser($this->auteur);
        $url = '/salle/tables/'.$this->commande->tableSalle->getId().'/ouvrir';
        $this->client->request('POST', $url, ['couverts' => '1']);
        self::assertResponseStatusCodeSame(403);
        $this->client->request('GET', $url);
        self::assertResponseStatusCodeSame(405);
    }
}
