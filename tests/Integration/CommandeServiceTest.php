<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Domain\{CalculBesoins, ReceptionAchat};
use App\Entity\{EtapeMenu, LigneCommande, Menu};

final class CommandeServiceTest extends StockMySqlTestCase
{
    public function testServiceImputeLaBaseEtLeDirectUneSeuleFoisAuCumpDuService(): void
    {
        [$portion] = $this->prise->envoyer($this->commande, [['offre' => $this->offre]]);
        self::assertNull($portion->coutMatiereHt);
        self::assertSame('10.000000', $this->journal->solde($this->beurre));
        self::assertSame('5.000000', $this->dispo->disponibles()[$this->beurre->getId()]);
        $this->prete($portion);
        $this->recevoir([[$this->beurre, '10', '40']]); // CUMP du beurre : 2 → 3.
        $this->cuisine->passer($portion, 'SERVI', $this->auteur);
        $servieLe = $portion->servieLe->format('Y-m-d H:i:s');
        $this->cuisine->passer($portion, 'SERVI', $this->auteur);
        $this->em->refresh($portion);
        self::assertSame('SERVI', $portion->statut);
        self::assertSame($servieLe, $portion->servieLe->format('Y-m-d H:i:s'));
        self::assertSame('15.000000', $this->journal->solde($this->beurre));
        self::assertSame('8.000000', $this->journal->solde($this->farine));
        self::assertSame('16.000000', $portion->coutMatiereHt); // 5 g × 3 + 2 g × 0,5.
        self::assertSame('15.000000', $this->dispo->disponibles()[$this->beurre->getId()]);
        self::assertCount(2, $this->journal->findBy(['portion' => $portion]));
        $beurreSorti = $this->journal->findOneBy(['portion' => $portion, 'ingredient' => $this->beurre]);
        self::assertSame('-5.000000', $beurreSorti->quantite);
        self::assertSame('3.000000', $beurreSorti->coutUnitaireHt);
        $this->recevoir([[$this->beurre, '15', '75']]);
        $this->em->refresh($portion);
        $this->em->refresh($beurreSorti);
        self::assertSame('4.000000', $this->beurre->cump);
        self::assertSame('3.000000', $beurreSorti->coutUnitaireHt);
        self::assertSame('16.000000', $portion->coutMatiereHt);
    }

    public function testPasDeDoubleReceptionMemeAvecDeuxLignesDuMemeIngredient(): void
    {
        $achat = $this->recevoir([[$this->beurre, '2', '8'], [$this->beurre, '3', '7']]);
        self::getContainer()->get(ReceptionAchat::class)->valider($achat, $this->auteur);
        self::assertSame('15.000000', $this->journal->solde($this->beurre));
        self::assertSame('2.333333', $this->beurre->cump);
        foreach ($achat->getLignes() as $ligne) {
            self::assertSame(1, $this->journal->count(['ligneAchat' => $ligne]));
            self::assertSame($ligne->quantiteLivree, $ligne->quantiteStock);
        }
    }

    public function testPanierAtomiqueEtReservationDansLesTroisStatutsActifs(): void
    {
        $article = ['offre' => $this->offre];
        $this->refuser(fn () => $this->prise->envoyer($this->commande, [$article, $article, $article]), 'Beurre test');
        self::assertNull($this->commande->getId());
        [$portion, $autre] = $this->prise->envoyer($this->commande, [$article, $article]);
        $this->refuser(fn () => $this->cuisine->passer($portion, 'SERVI', $this->auteur), 'interdite');
        foreach (['EN_ATTENTE', 'EN_PREPARATION', 'PRET'] as $statut) {
            $this->cuisine->passer($portion, $statut, $this->auteur);
            self::assertFalse($this->dispo->platDisponible($this->offre->plat));
            $this->refuser(fn () => $this->prise->envoyer($this->commande, [$article]), 'Stock insuffisant');
        }
        self::assertSame(2, $this->em->getRepository(LigneCommande::class)->count(['commande' => $this->commande]));
        self::assertSame('10.000000', $this->journal->solde($this->beurre));
        $this->cuisine->passer($autre, 'ANNULE', $this->auteur);
        self::assertTrue($this->dispo->platDisponible($this->offre->plat));
        self::assertSame(0, $this->journal->count(['portion' => $autre]));
        $this->refuser(fn () => $this->cuisine->passer($autre, 'SERVI', $this->auteur), 'interdite');
    }

    public function testRupturePhysiquePuisReapprovisionnementSansChangerLaCarte(): void
    {
        $this->pertes->enregistrer($this->farine, '10', 'g', 'PEREMPTION', $this->auteur);
        self::assertSame('0.000000', $this->journal->solde($this->farine));
        self::assertFalse($this->dispo->platDisponible($this->offre->plat));
        $this->refuser(fn () => $this->prise->envoyer($this->commande, [['offre' => $this->offre]]), 'Farine test');
        $this->recevoir([[$this->farine, '2', '1']]);
        self::assertTrue($this->dispo->platDisponible($this->offre->plat));
        self::assertCount(1, $this->prise->envoyer($this->commande, [['offre' => $this->offre]]));
    }

    public function testMenuExigeUneCombinaisonCompleteEtReserveUniquementLesChoixVendus(): void
    {
        $sable = $this->plat('Sablé');
        $this->composer($sable, $this->beurre, '6', 'g');
        $galette = $this->plat('Galette');
        $this->composer($galette, $this->farine, '8', 'g');
        $menu = new Menu();
        $menu->nom = 'Menu test';
        $entree = new EtapeMenu();
        $entree->nom = 'Entrée';
        $entree->setPlats([$sable]);
        $menu->addEtape($entree);
        $suite = new EtapeMenu();
        $suite->nom = 'Suite';
        $suite->position = 2;
        $suite->setPlats([$sable]);
        $menu->addEtape($suite);
        $this->em->persist($menu);
        $offre = $this->offre($menu);
        $this->em->flush();
        self::assertTrue($this->dispo->platDisponible($sable));
        self::assertFalse($this->dispo->menuDisponible($menu)); // 6 g par étape ; seulement 10 g en stock.
        $entree->setPlats([$sable, $galette]);
        $this->em->flush();
        self::assertTrue($this->dispo->menuDisponible($menu));
        [$sixGrammes, $huitGrammes] = $entree->getOptions()->getValues();
        $dessert = $suite->getOptions()->first();
        $envoyer = fn (array $choix) => $this->prise->envoyer($this->commande, [['offre' => $offre, 'choix' => $choix]]);
        $this->refuser(fn () => $envoyer([$sixGrammes]), 'par étape');
        $this->refuser(fn () => $envoyer([$sixGrammes, $huitGrammes]), 'par étape');
        $this->refuser(fn () => $envoyer([$sixGrammes, $dessert]), 'Beurre test');
        $besoins = (new CalculBesoins())->menu($menu, [$dessert, $huitGrammes]);
        self::assertSame('8.000000', $besoins[spl_object_id($this->farine)]['quantite']);
        self::assertSame('6.000000', $besoins[spl_object_id($this->beurre)]['quantite']);
        [$premiere, $seconde] = $envoyer([$dessert, $huitGrammes]);
        self::assertSame($premiere->ligne, $seconde->ligne);
        self::assertSame('Galette', $premiere->libellePlat);
        self::assertSame('9.99', $premiere->partPrixHt);
        self::assertSame('10.00', $seconde->partPrixHt);
        self::assertFalse($this->dispo->menuDisponible($menu));
        $this->prete($premiere);
        $this->cuisine->passer($premiere, 'SERVI', $this->auteur);
        self::assertSame('2.000000', $this->journal->solde($this->farine));
        self::assertSame('10.000000', $this->journal->solde($this->beurre));
        self::assertSame('EN_ATTENTE', $seconde->statut);
    }
}
