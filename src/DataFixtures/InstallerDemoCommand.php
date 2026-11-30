<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\Allergene;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\{ArrayInput, InputInterface};
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:demo:installer', description: 'Migrer la base et charger la démonstration uniquement en l’absence de données métier.')]
final class InstallerDemoCommand extends Command
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $db = $this->em->getConnection();
        $verrou = 'restaurant-demo-'.sha1($db->getDatabase());
        if ((int) $db->fetchOne('SELECT GET_LOCK(?, 120)', [$verrou]) !== 1) {
            throw new \RuntimeException('Une autre installation utilise cette base. Réessayez après sa fin.');
        }
        try {
            $statut = $this->lancer('doctrine:migrations:migrate', [], $output);
            if ($statut !== Command::SUCCESS) {
                return $statut;
            }
            if (!$this->baseVierge()) {
                $output->writeln('Données métier existantes : démonstration conservée, aucune fixture chargée.');

                return Command::SUCCESS;
            }

            // ORMExecutor charge toutes les fixtures dans une transaction ; aucune purge, même au premier lancement.
            return $this->lancer('doctrine:fixtures:load', ['--append' => true], $output);
        } finally {
            $db->fetchOne('SELECT RELEASE_LOCK(?)', [$verrou]);
        }
    }

    private function baseVierge(): bool
    {
        $db = $this->em->getConnection();
        foreach ($this->em->getMetadataFactory()->getAllMetadata() as $entite) {
            $table = $db->getDatabasePlatform()->quoteSingleIdentifier($entite->getTableName());
            if ($entite->getName() === Allergene::class) {
                // La migration OFF installe ce référentiel même sur une base neuve.
                $ligne = $db->fetchOne("SELECT 1 FROM $table WHERE code NOT IN (?) LIMIT 1", [array_values(Allergene::TAXONOMIE_OFF)], [ArrayParameterType::STRING]);
            } else {
                $ligne = $db->fetchOne("SELECT 1 FROM $table LIMIT 1");
            }
            if ($ligne !== false) {
                return false;
            }
        }

        return true;
    }

    private function lancer(string $commande, array $options, OutputInterface $output): int
    {
        $entree = new ArrayInput($options);
        $entree->setInteractive(false);

        return $this->getApplication()->find($commande)->run($entree, $output);
    }
}
