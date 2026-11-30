<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\{Carte, Commande, Ingredient, LigneCommande, Utilisateur};

final class SalleWebTest extends ServiceWebTestCase
{
    public function testOuvrirReprendreComposerUnMenuEtEnvoyerLePanierUneSeuleFois(): void
    {
        $menu = $this->menuDeuxEtapes();
        [$entree, $dessert] = $menu->menu->getEtapes()->getValues();
        $principal = $entree->getOptions()->first()->getId();
        $biscuit = $dessert->getOptions()->first()->getId();
        $table = $this->commande->tableSalle;
        $this->client->loginUser($this->auteur)->followRedirects();
        $this->client->request('GET', '/salle');
        $ouvrir = $this->formulaire('#table-'.$table->getId().' form');
        $this->client->submit($ouvrir, ['couverts' => '3']);
        self::assertSelectorTextContains('[role=alert]', 'capacité');
        self::assertSame(0, $this->em->getRepository(Commande::class)->count(['tableSalle' => $table]));
        $this->client->submit($ouvrir, ['couverts' => '2']);
        self::assertRouteSame('salle_commande');
        $commande = $this->em->getRepository(Commande::class)->findOneBy(['tableSalle' => $table]);
        self::assertSame(2, $commande->couverts);
        $id = $commande->getId();
        $this->client->submit($ouvrir);
        self::assertSelectorTextContains('[role=alert]', 'déjà une commande');
        $this->client->clickLink('Reprendre la commande n° '.$id);

        $formMenu = $this->formulaire('#offre-'.$menu->getId().' form');
        $token = $formMenu->getPhpValues()['_token'];
        foreach ([[$principal], [$principal, $principal], [$principal, 2147483647]] as $invalide) {
            $this->client->request('POST', $formMenu->getUri(), ['_token' => $token, 'choix' => $invalide]);
            self::assertSelectorExists('[role=alert]');
            self::assertSelectorCount(0, '#panier li');
        }
        $this->client->submit($formMenu, ['choix' => [$entree->getId() => $principal, $dessert->getId() => $biscuit]]);
        self::assertSelectorTextContains('#panier', 'Plat en sauce / Biscuit test');
        $plat = $this->formulaire('#offre-'.$this->offre->getId().' form');
        $this->client->submit($plat);
        self::assertSelectorCount(2, '#panier li');
        self::assertSelectorTextContains('#panier', '39.98 MAD HT');
        self::assertSelectorExists('#offre-'.$this->offre->getId().' button[disabled]');
        $this->client->submit($plat); // Le même plat disponible seul ne tient plus dans ce panier.
        self::assertSelectorTextContains('[role=alert]', 'Stock insuffisant');
        self::assertSelectorCount(2, '#panier li');
        self::assertSame(0, $this->em->getRepository(LigneCommande::class)->count(['commande' => $commande]));

        $envoyer = $this->client->getCrawler()->selectButton('Envoyer en cuisine')->form();
        $this->client->submit($envoyer);
        self::assertSelectorTextContains('[role=status]', '3 portion(s)');
        self::assertSelectorCount(2, '#suivi h3');
        self::assertSelectorCount(3, '#suivi li');
        self::assertSelectorTextContains('#suivi', 'Dessert : Biscuit test — En attente');
        self::assertSelectorCount(0, '#panier li');
        $this->client->submit($envoyer);
        self::assertSelectorTextContains('[role=alert]', 'déjà été envoyé');
        self::assertSame(2, $this->em->getRepository(LigneCommande::class)->count(['commande' => $commande]));
        self::assertSame('10.000000', $this->journal->solde($this->beurre));
        $this->client->submitForm('Clôturer la table');
        self::assertSelectorTextContains('[role=alert]', 'portions sont encore en cours');
    }

    public function testRecontroleApresUnePerteConserveLeBrouillonEtPermetDeLeCorriger(): void
    {
        $this->client->loginUser($this->auteur)->followRedirects();
        $this->client->request('GET', '/salle');
        $this->client->submitForm('Ouvrir la table '.$this->commande->tableSalle->numero);
        $plat = $this->formulaire('#offre-'.$this->offre->getId().' form');
        $this->client->submit($plat);
        $this->client->submit($plat);
        $envoyer = $this->client->getCrawler()->selectButton('Envoyer en cuisine')->form();

        $beurre = $this->em->find(Ingredient::class, $this->beurre->getId());
        $auteur = $this->em->find(Utilisateur::class, $this->auteur->getId());
        $this->pertes->enregistrer($beurre, '1', 'g', 'CASSE', $auteur);
        $this->client->submit($envoyer);
        self::assertSelectorTextContains('#panier [role=alert]', 'Beurre test');
        self::assertSelectorExists('#panier button[disabled]');
        self::assertSelectorCount(2, '#panier li');
        self::assertSelectorCount(0, '#suivi li');
        $this->client->submitForm('Retirer');
        $this->client->submitForm('Envoyer en cuisine');
        self::assertSelectorCount(1, '#suivi li');
        self::assertSame('9.000000', $this->journal->solde($this->beurre));
        self::assertSame('4.000000', $this->dispo->disponibles()[$this->beurre->getId()]);
    }

    public function testSeulesLesCartesEnVigueurPeuventEntrerAuPanier(): void
    {
        $ancienne = new Carte();
        $ancienne->nom = 'Ancienne carte';
        $ancienne->debut = new \DateTimeImmutable('-2 days');
        $ancienne->fin = new \DateTimeImmutable('yesterday');
        $this->em->persist($ancienne);
        $retiree = $this->offre($this->offre->plat);
        $retiree->carte = $ancienne;
        $this->em->flush();
        $this->client->loginUser($this->auteur)->followRedirects();
        $this->client->request('GET', '/salle');
        $this->client->submitForm('Ouvrir la table '.$this->commande->tableSalle->numero);
        self::assertSelectorNotExists('#offre-'.$retiree->getId());
        $url = $this->client->getRequest()->getPathInfo();
        $token = $this->formulaire('#offre-'.$this->offre->getId().' form')->getPhpValues()['_token'];
        $this->client->request('POST', $url.'/panier/ajouter/'.$retiree->getId(), ['_token' => $token]);
        self::assertSelectorTextContains('[role=alert]', 'plus à la carte');
        self::assertSelectorCount(0, '#panier li');
    }

    public function testUneModificationDeLOffreNeSubstituePasUnAutrePrixOuPlatAuPanierAccepte(): void
    {
        $nouveau = $this->plat('Nouveau plat du jour');
        $this->composer($nouveau, $this->farine, '1', 'g');
        $this->em->flush();
        $this->client->loginUser($this->auteur)->followRedirects();
        $this->client->request('GET', '/salle');
        $this->client->submitForm('Ouvrir la table '.$this->commande->tableSalle->numero);
        $this->client->submit($this->formulaire('#offre-'.$this->offre->getId().' form'));
        $envoyer = $this->client->getCrawler()->selectButton('Envoyer en cuisine')->form();

        $db = $this->em->getConnection();
        $offre = ['id' => $this->offre->getId()];
        $db->update('offre_carte', ['prix_ht' => '21.00'], $offre);
        $this->client->submit($envoyer);
        self::assertSelectorTextContains('#panier [role=alert]', 'Le prix de Plat en sauce a changé');
        $db->update('offre_carte', ['prix_ht' => '19.99', 'plat_id' => $nouveau->getId()], $offre);
        $this->client->submit($envoyer);
        self::assertSelectorTextContains('#panier [role=alert]', 'L’article proposé a changé');
        self::assertSelectorCount(0, '#suivi li');
        self::assertSelectorTextContains('#panier li', 'Plat en sauce');
        $this->client->submitForm('Retirer');
        $this->client->submit($this->formulaire('#offre-'.$this->offre->getId().' form'));
        $this->client->submitForm('Envoyer en cuisine');
        self::assertSelectorTextContains('#suivi li', 'Nouveau plat du jour');
    }
}
