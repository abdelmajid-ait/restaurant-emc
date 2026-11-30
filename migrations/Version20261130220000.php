<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261130220000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Distinguer le relevé Open Food Facts du dernier contrôle manuel et conserver les mentions existantes.';
    }

    public function isTransactional(): bool
    {
        return false;
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE produit_achete ADD releve_off JSON DEFAULT NULL, ADD revision_allergenes INT DEFAULT 0 NOT NULL');
        $this->addSql('ALTER TABLE mention_allergene ADD mention_verifiee VARCHAR(12) DEFAULT NULL');
        $this->addSql("UPDATE produit_achete SET etat_allergenes = 'A_VERIFIER' WHERE etat_allergenes = 'VERIFIE' AND (validateur_id IS NULL OR verifie_le IS NULL OR COALESCE(TRIM(source_allergenes), '') = '')");
        $this->addSql("UPDATE mention_allergene m JOIN produit_achete p ON p.id = m.produit_id SET m.mention_verifiee = m.mention WHERE p.etat_allergenes = 'VERIFIE'");
        foreach (['Gluten', 'Crustacés', 'Œufs', 'Poisson', 'Arachides', 'Soja', 'Lait', 'Fruits à coque', 'Céleri', 'Moutarde', 'Sésame', 'Sulfites', 'Lupin', 'Mollusques', 'Caviar rouge', 'Orange', 'Kiwi', 'Banane', 'Pêche', 'Pomme', 'Bœuf', 'Porc', 'Poulet', 'Igname du Japon', 'Gélatine', 'Matsutaké'] as $code) {
            $this->addSql('INSERT INTO allergene (code, nom) VALUES (?, ?) ON DUPLICATE KEY UPDATE id = id', [$code, $code]);
        }
    }

    public function down(Schema $schema): void
    {
        $this->abortIf((bool) $this->connection->fetchOne('SELECT COUNT(*) FROM produit_achete WHERE revision_allergenes > 0'), 'Des contrôles allergènes ont été réalisés ; conserver leur traçabilité.');
        $this->addSql('ALTER TABLE mention_allergene DROP mention_verifiee');
        $this->addSql('ALTER TABLE produit_achete DROP releve_off, DROP revision_allergenes');
    }
}
