<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

final class InstallationDemoTest extends KernelTestCase
{
    public function testUnAllergeneHorsReferentielSuffitPourConserverLaBase(): void
    {
        $app = new Application(self::bootKernel());
        $db = self::getContainer()->get(EntityManagerInterface::class)->getConnection();
        $db->beginTransaction();
        try {
            $code = 'Fournisseur-'.bin2hex(random_bytes(6));
            $db->insert('allergene', ['code' => $code, 'nom' => 'Étiquette fournisseur']);
            $comptes = $db->fetchOne('SELECT COUNT(*) FROM utilisateur');

            $installation = new CommandTester($app->find('app:demo:installer'));
            self::assertSame(Command::SUCCESS, $installation->execute([], ['interactive' => false]));
            self::assertStringContainsString('aucune fixture chargée', $installation->getDisplay());
            self::assertSame($comptes, $db->fetchOne('SELECT COUNT(*) FROM utilisateur'));
            self::assertSame('Étiquette fournisseur', $db->fetchOne('SELECT nom FROM allergene WHERE code = ?', [$code]));
        } finally {
            $db->rollBack();
        }
    }
}
