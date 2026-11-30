<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Admin\EditionCatalogue;
use App\Entity\MouvementStock;

final class InventairePertesTest extends StockMySqlTestCase
{
    public function testInventairePositifNegatifEtNulSansDeduireLesReservations(): void
    {
        $this->prise->envoyer($this->commande, [['offre' => $this->offre]]);
        $sel = $this->ingredient('Sel test');
        $this->em->flush();
        $edition = self::getContainer()->get(EditionCatalogue::class);
        self::assertFalse($edition->referenceUtilisee($sel));
        $inv = $this->inventaires->ouvrir($this->auteur, [$sel, $this->farine, $this->beurre]);
        self::assertTrue($edition->referenceUtilisee($sel)); // L'unité du comptage reste stable, même sans produit acheté.
        $this->inventaires->saisir($inv, [$this->farine->getId() => '7.5', $this->beurre->getId() => '13']);
        $this->refuser(fn () => $this->inventaires->valider($inv), 'non saisie');
        self::assertSame('10.000000', $this->journal->solde($this->beurre));
        $this->inventaires->saisir($inv, [$sel->getId() => '0']);
        $lignes = $this->inventaires->lignes($inv);
        self::assertSame('3.000000', $lignes[$this->beurre->getId()]->ecart());
        self::assertSame('-2.500000', $lignes[$this->farine->getId()]->ecart());
        self::assertSame('0.000000', $lignes[$sel->getId()]->ecart());
        $this->inventaires->valider($inv);
        $this->inventaires->valider($inv);
        self::assertSame('VALIDE', $inv->etat);
        self::assertSame('13.000000', $this->journal->solde($this->beurre));
        self::assertSame('7.500000', $this->journal->solde($this->farine));
        self::assertSame('8.000000', $this->dispo->disponibles()[$this->beurre->getId()]);
        $ajustements = $this->journal->findBy(['auteur' => $this->auteur, 'type' => MouvementStock::AJUSTEMENT_INVENTAIRE]);
        self::assertCount(2, $ajustements);
        self::assertSame(0, $this->journal->count(['ligneInventaire' => $lignes[$sel->getId()]]));
        self::assertSame('2.000000', $this->journal->findOneBy(['ligneInventaire' => $lignes[$this->beurre->getId()]])->coutUnitaireHt);
        $this->refuser(fn () => $this->inventaires->saisir($inv, [$sel->getId() => '1']), 'déjà validé');
    }

    public function testDeuxMouvementsDeSoldeNetNulExigentUnNouveauComptage(): void
    {
        $inv = $this->inventaires->ouvrir($this->auteur, [$this->beurre, $this->farine]);
        $comptes = [$this->beurre->getId() => '12', $this->farine->getId() => '0'];
        $this->inventaires->saisir($inv, $comptes);
        $this->pertes->enregistrer($this->farine, '2', 'g', 'PEREMPTION', $this->auteur);
        $this->recevoir([[$this->farine, '2', '2']]);
        self::assertSame('10.000000', $this->journal->solde($this->farine));
        $this->refuser(fn () => $this->inventaires->valider($inv), 'recompter');
        $this->em->refresh($inv);
        self::assertSame('BROUILLON', $inv->etat);
        self::assertSame('10.000000', $this->journal->solde($this->beurre));
        self::assertSame(0, $this->journal->count(['type' => MouvementStock::AJUSTEMENT_INVENTAIRE, 'auteur' => $this->auteur]));
        $this->inventaires->recompter($inv);
        self::assertNull($this->inventaires->lignes($inv)[$this->farine->getId()]->comptee);
        $this->inventaires->saisir($inv, $comptes);
        $this->inventaires->valider($inv);
        self::assertSame('0.000000', $this->journal->solde($this->farine));
    }

    public function testAncienBrouillonSansRepereExigeUnRecomptage(): void
    {
        $inv = $this->inventaires->ouvrir($this->auteur, [$this->beurre]);
        $this->em->getConnection()->update('ligne_inventaire', ['dernier_mouvement_id' => null, 'comptee' => '5'], ['inventaire_id' => $inv->getId()]);
        $this->refuser(fn () => $this->inventaires->valider($inv), 'recompter');
        self::assertSame('10.000000', $this->journal->solde($this->beurre));
        $this->inventaires->recompter($inv);
        $this->inventaires->saisir($inv, [$this->beurre->getId() => '5']);
        $this->inventaires->valider($inv);
        self::assertSame('5.000000', $this->journal->solde($this->beurre));
    }

    public function testPerteDeBaseSignaleLesPortionsEtLeServiceInsuffisantNeDebiteRien(): void
    {
        $article = ['offre' => $this->offre];
        [$premiere, $seconde] = $this->prise->envoyer($this->commande, [$article, $article]);
        $this->prete($premiere);
        $this->prete($seconde);
        $this->pertes->enregistrer($this->base, '50', 'mL', 'CASSE', $this->auteur);
        $pertes = $this->journal->findBy(['type' => 'PERTE', 'auteur' => $this->auteur]);
        self::assertCount(2, $pertes);
        foreach ($pertes as $perte) {
            self::assertSame('CASSE', $perte->motif);
            self::assertSame($perte->ingredient->cump, $perte->coutUnitaireHt);
            self::assertNull($perte->portion);
        }
        self::assertSame('6.000000', $this->journal->solde($this->beurre));
        self::assertSame('8.000000', $this->journal->solde($this->farine));
        $disponibles = $this->dispo->disponibles();
        self::assertSame('-4.000000', $disponibles[$this->beurre->getId()]);
        $alertes = $this->dispo->portionsAArbitrer($disponibles);
        self::assertSame(['Beurre test'], $alertes[$premiere->getId()]);
        self::assertSame(['Beurre test'], $alertes[$seconde->getId()]);
        $this->cuisine->passer($premiere, 'SERVI', $this->auteur);
        $this->refuser(fn () => $this->cuisine->passer($seconde, 'SERVI', $this->auteur), 'Beurre test');
        $this->em->refresh($seconde);
        self::assertSame('PRET', $seconde->statut);
        self::assertNull($seconde->servieLe);
        self::assertNull($seconde->coutMatiereHt);
        self::assertSame(0, $this->journal->count(['portion' => $seconde]));
        self::assertSame('1.000000', $this->journal->solde($this->beurre));
        self::assertSame('6.000000', $this->journal->solde($this->farine));
        $this->refuser(fn () => $this->prise->envoyer($this->commande, [$article]), 'Beurre test');
    }

    public function testUnePerteInvalideOuSuperieureAuStockEstRefuseeEnEntier(): void
    {
        $this->refuser(fn () => $this->pertes->enregistrer($this->beurre, '1', 'g', 'AUTRE', $this->auteur), 'Motif');
        $this->refuser(fn () => $this->pertes->enregistrer($this->farine, '-2', 'g', 'CASSE', $this->auteur), 'Quantité');
        $this->refuser(fn () => $this->pertes->enregistrer($this->beurre, '1', 'L', 'CASSE', $this->auteur), 'dimensions');
        $this->refuser(fn () => $this->pertes->enregistrer($this->base, '1', 'L', 'ERREUR_CUISINE', $this->auteur), 'Stock insuffisant');
        self::assertSame(0, $this->journal->count(['type' => 'PERTE', 'auteur' => $this->auteur]));
        $this->pertes->enregistrer($this->farine, '0.002', 'kg', 'ERREUR_CUISINE', $this->auteur);
        self::assertSame('8.000000', $this->journal->solde($this->farine));
    }
}
