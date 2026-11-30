<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Domain\{DisponibiliteStock, PriseCommande, ServiceCuisine};
use App\Entity\{Commande, MouvementStock, OffreCarte, PortionCuisine, TableSalle, Utilisateur};
use App\Kernel;
use Doctrine\DBAL\Exception\LockWaitTimeoutException;
use Doctrine\ORM\EntityManagerInterface;

final class ConcurrenceStockTest extends StockMySqlTestCase
{
    public function testDeuxSessionsSeDisputentLeDernierStockPuisConfirmentLeMemeService(): void
    {
        $connexion = $this->em->getConnection();
        // Rendre uniquement le petit catalogue de ce test visible de l'autre session MySQL.
        $connexion->commit();
        $secondNoyau = new Kernel('test', true);
        $portions = [];
        $autreConnexion = null;
        try {
            $secondNoyau->boot();
            $services = $secondNoyau->getContainer()->get('test.service_container');
            $autreEm = $services->get(EntityManagerInterface::class);
            $autreConnexion = $autreEm->getConnection();
            self::assertNotEquals($connexion->fetchOne('SELECT CONNECTION_ID()'), $autreConnexion->fetchOne('SELECT CONNECTION_ID()'));
            $autreConnexion->executeStatement('SET SESSION innodb_lock_wait_timeout = 1');
            $autreConnexion->beginTransaction();
            $autreOffre = $autreEm->find(OffreCarte::class, $this->offre->getId());
            $autreCommande = new Commande();
            $autreCommande->serveur = $autreEm->find(Utilisateur::class, $this->auteur->getId());
            $autreCommande->tableSalle = $autreEm->find(TableSalle::class, $this->commande->tableSalle->getId());
            $autrePrise = $services->get(PriseCommande::class);
            $commander = fn () => $autrePrise->envoyer($autreCommande, [['offre' => $autreOffre]]);
            self::assertTrue($services->get(DisponibiliteStock::class)->platDisponible($autreOffre->plat));

            $connexion->beginTransaction();
            $portions = $this->prise->envoyer($this->commande, [['offre' => $this->offre], ['offre' => $this->offre]]);
            // Commandes différentes : c'est l'ingrédient commun qui bloque, pas la table ou la commande.
            $this->attendLeVerrou($commander);
            $connexion->commit();
            $this->refuser($commander, 'Stock insuffisant');
            self::assertNull($autreCommande->getId());
            $autreConnexion->rollBack(); // Fin de cette demande : InnoDB garde certains verrous après un rollback au savepoint.

            $portion = $portions[0];
            $this->prete($portion);
            $autreConnexion->beginTransaction();
            $autrePortion = $autreEm->find(PortionCuisine::class, $portion->getId());
            self::assertSame('PRET', $autrePortion->statut);
            $autreCuisine = $services->get(ServiceCuisine::class);
            $confirmer = fn () => $autreCuisine->passer($autrePortion, 'SERVI', $autreCommande->serveur);
            $connexion->beginTransaction();
            $this->cuisine->passer($portion, 'SERVI', $this->auteur);
            $this->attendLeVerrou($confirmer);
            $connexion->commit();
            $confirmer();
            self::assertSame('SERVI', $autrePortion->statut);
            self::assertSame('11.000000', $autrePortion->coutMatiereHt);
            self::assertSame(2, $autreEm->getRepository(MouvementStock::class)->count(['portion' => $autrePortion]));
            self::assertSame('5.000000', $this->journal->solde($this->beurre));
        } finally {
            if ($autreConnexion?->isTransactionActive()) {
                $autreConnexion->rollBack();
            }
            $secondNoyau->shutdown();
            if ($connexion->isTransactionActive()) {
                $connexion->rollBack();
            }
            $this->retirerDonneesDuScenario($portions);
        }
    }

    private function attendLeVerrou(callable $operation): void
    {
        try {
            $operation();
            self::fail('La seconde session aurait dû attendre le COMMIT de la première.');
        } catch (LockWaitTimeoutException $erreur) {
            self::assertSame(1205, $erreur->getCode()); // ER_LOCK_WAIT_TIMEOUT sous InnoDB.
        }
    }

    private function retirerDonneesDuScenario(array $portions): void
    {
        $lignesAchat = $this->livraisonInitiale->getLignes()->getValues();
        $objets = [
            ...$portions, ...array_column($portions, 'ligne'), $this->commande, $this->commande->tableSalle,
            $this->offre, ...$this->offre->plat->getComposants(), ...$this->base->getComposants(),
            $this->offre->plat, $this->base, $this->carte, ...$lignesAchat, $this->livraisonInitiale,
            ...array_column($lignesAchat, 'produit'), $this->livraisonInitiale->fournisseur,
            $this->farine, $this->beurre, $this->auteur, ...$this->nouvellesUnites,
        ];
        $db = $this->em->getConnection();
        $db->transactional(function () use ($db, $objets): void {
            $db->delete('mouvement_stock', ['auteur_id' => $this->auteur->getId()]);
            foreach ($objets as $objet) {
                if ($objet->getId() !== null) {
                    $db->delete($this->em->getClassMetadata($objet::class)->getTableName(), ['id' => $objet->getId()]);
                }
            }
        });
    }
}
