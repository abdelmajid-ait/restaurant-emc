<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\{Commande, PortionCuisine, TableSalle};
use Symfony\Component\DomCrawler\Crawler;

final class CuisineWebTest extends ServiceWebTestCase
{
    public function testFileParAncienneteTransitionsServiceUniqueEtSuiviEnSalle(): void
    {
        $cuisinier = $this->compte('ROLE_CUISINE');
        $menu = $this->menuDeuxEtapes();
        [$entree, $dessert] = $menu->menu->getEtapes()->getValues();
        [$portion, $biscuit] = $this->prise->envoyer($this->commande, [[
            'offre' => $menu, 'choix' => [$entree->getOptions()->first(), $dessert->getOptions()->first()],
        ]]);
        $autreTable = new TableSalle();
        $autreTable->numero = $this->commande->tableSalle->numero + 1;
        $this->em->persist($autreTable);
        $this->em->flush();
        $autre = new Commande();
        $autre->tableSalle = $autreTable;
        $autre->serveur = $this->auteur;
        $this->prise->envoyer($autre, [['offre' => $this->offre]], new \DateTimeImmutable('yesterday'));

        $this->client->loginUser($cuisinier)->followRedirects();
        $page = $this->client->request('GET', '/cuisine');
        $tables = $page->filter('#statut-EN_ATTENTE h3')->each(static fn (Crawler $titre): string => $titre->text());
        self::assertLessThan(array_search((string) $this->commande->tableSalle, $tables, true), array_search((string) $autreTable, $tables, true));
        $bon = '#portion-'.$portion->getId();
        self::assertSelectorTextContains('#statut-EN_ATTENTE '.$bon, 'Menu du service · Entrée');
        $urlService = '/cuisine/portions/'.$portion->getId().'/SERVI';
        $token = $this->formulaire($bon.' form')->getPhpValues()['_token'];
        $this->client->request('POST', $urlService, ['_token' => $token]);
        self::assertSelectorTextContains('[role=alert]', 'Transition de portion interdite');
        self::assertSelectorExists('#statut-EN_ATTENTE '.$bon);
        $this->client->submit($this->formulaire($bon.' form'));
        self::assertSelectorExists('#statut-EN_PREPARATION '.$bon);
        $this->client->submit($this->formulaire($bon.' form'));
        self::assertSelectorExists('#statut-PRET '.$bon);
        self::assertSame(0, $this->journal->count(['portion' => $portion]));
        $servir = $this->formulaire($bon.' form');
        $this->client->submit($servir);
        $this->client->submit($servir);
        self::assertSelectorExists('#statut-SERVI '.$bon);
        self::assertSame('5.000000', $this->journal->solde($this->beurre));
        self::assertSame('8.000000', $this->journal->solde($this->farine));
        self::assertSame(2, $this->journal->count(['portion' => $portion, 'auteur' => $cuisinier]));
        self::assertSame('11.000000', $this->em->find(PortionCuisine::class, $portion->getId())->coutMatiereHt);

        $bonDessert = '#portion-'.$biscuit->getId().' form';
        foreach (['EN_ATTENTE', 'EN_PREPARATION', 'PRET'] as $statut) {
            $this->client->submit($this->formulaire('#statut-'.$statut.' '.$bonDessert));
        }
        $this->client->loginUser($this->auteur);
        $url = '/salle/commandes/'.$this->commande->getId();
        $this->client->request('GET', $url);
        self::assertSelectorTextContains('#suivi', 'Dessert : Biscuit test — Servie');
        $this->client->submitForm('Clôturer la table');
        self::assertRouteSame('salle_accueil');
        self::assertSelectorTextContains('#table-'.$this->commande->tableSalle->getId(), 'Table libre');
        $this->client->request('GET', $url);
        self::assertSelectorNotExists('#panier');
        self::assertSelectorCount(2, '#suivi li');
    }

    public function testRuptureNommeLesPortionsEtLIngredientSansServicePartiel(): void
    {
        $cuisinier = $this->compte('ROLE_CUISINE');
        [$portion, $autre] = $this->prise->envoyer($this->commande, [['offre' => $this->offre], ['offre' => $this->offre]]);
        $this->prete($portion);
        $this->pertes->enregistrer($this->beurre, '6', 'g', 'CASSE', $this->auteur);
        $this->client->loginUser($cuisinier)->followRedirects();
        $this->client->request('GET', '/cuisine');
        self::assertSelectorTextContains('[role=alert]', 'Rupture de stock');
        foreach ([$portion, $autre] as $alertee) {
            self::assertSelectorTextContains('#portion-'.$alertee->getId().' .erreur', 'Beurre test');
        }
        $this->client->submit($this->formulaire('#portion-'.$portion->getId().' form'));
        self::assertSelectorTextContains('[role=alert]', 'Stock insuffisant : Beurre test');
        self::assertSelectorExists('#statut-PRET #portion-'.$portion->getId());
        self::assertNull($this->em->find(PortionCuisine::class, $portion->getId())->coutMatiereHt);
        self::assertSame(0, $this->journal->count(['portion' => $portion]));
        self::assertSame('4.000000', $this->journal->solde($this->beurre));
        self::assertSame('10.000000', $this->journal->solde($this->farine));
    }
}
