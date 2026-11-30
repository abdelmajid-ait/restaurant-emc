<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Entity\{Inventaire, PortionCuisine};
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;

final class CommandesConsoleTest extends StockMySqlTestCase
{
    public function testPanierServiceEtComptageParLesCommandesSymfony(): void
    {
        $this->em->persist($this->commande);
        $this->em->flush();
        $console = new Application(self::$kernel);
        $envoi = new CommandTester($console->find('app:commande:envoyer'));
        $envoi->execute(['commande' => (string) $this->commande->getId(), 'articles' => [(string) $this->offre->getId()]]);
        $envoi->assertCommandIsSuccessful();
        $portion = $this->em->getRepository(PortionCuisine::class)->findOneBy(['plat' => $this->offre->plat]);
        self::assertStringContainsString('Portion '.$portion->getId(), $envoi->getDisplay());
        $cuisine = new CommandTester($console->find('app:cuisine:portion'));
        foreach (['EN_PREPARATION', 'PRET', 'SERVI', 'SERVI'] as $statut) {
            $cuisine->execute(['portion' => (string) $portion->getId(), 'statut' => $statut, 'auteur' => $this->auteur->identifiant]);
            $cuisine->assertCommandIsSuccessful();
        }
        self::assertSame('5.000000', $this->journal->solde($this->beurre));
        $comptage = new CommandTester($console->find('app:inventaire'));
        $comptage->execute(['action' => 'ouvrir', 'reference' => $this->auteur->identifiant, 'valeurs' => [(string) $this->beurre->getId()]]);
        $comptage->assertCommandIsSuccessful();
        $inv = $this->em->getRepository(Inventaire::class)->findOneBy(['responsable' => $this->auteur]);
        $comptage->execute(['action' => 'saisir', 'reference' => (string) $inv->getId(), 'valeurs' => [$this->beurre->getId().'=4.25']]);
        $comptage->assertCommandIsSuccessful();
        self::assertStringContainsString('-0.750000', $comptage->getDisplay());
        $comptage->execute(['action' => 'valider', 'reference' => (string) $inv->getId()]);
        $comptage->assertCommandIsSuccessful();
        self::assertSame('4.250000', $this->journal->solde($this->beurre));
    }
}
