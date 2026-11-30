<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261130210000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Suivre le dernier mouvement au comptage et nommer les ajustements d’inventaire sans modifier les quantités historiques.';
    }

    public function isTransactional(): bool
    {
        return false;
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE ligne_inventaire ADD dernier_mouvement_id INT DEFAULT NULL, MODIFY comptee NUMERIC(18, 6) DEFAULT NULL');
        $this->renommerAjustements('AJUSTEMENT', 'AJUSTEMENT_INVENTAIRE', 24);
    }

    public function down(Schema $schema): void
    {
        $this->abortIf((bool) $this->connection->fetchOne('SELECT COUNT(*) FROM ligne_inventaire WHERE comptee IS NULL'), 'Saisir les comptages en cours avant de revenir à la version précédente.');
        $this->renommerAjustements('AJUSTEMENT_INVENTAIRE', 'AJUSTEMENT', 12);
        $this->addSql('ALTER TABLE ligne_inventaire DROP dernier_mouvement_id, MODIFY comptee NUMERIC(18, 6) NOT NULL');
    }

    private function renommerAjustements(string $avant, string $apres, int $largeur): void
    {
        $contrainte = <<<'SQL'
            CHECK (cout_unitaire_ht >= 0 AND quantite <> 0
                AND ((ligne_achat_id IS NOT NULL) + (portion_id IS NOT NULL) + (ligne_inventaire_id IS NOT NULL) + (motif IS NOT NULL)) = 1
                AND ((type = 'RECEPTION' AND ligne_achat_id IS NOT NULL AND quantite > 0)
                  OR (type = 'SERVICE' AND portion_id IS NOT NULL AND quantite < 0)
                  OR (type = 'PERTE' AND motif IS NOT NULL AND quantite < 0)
                  OR (type IN (%s) AND ligne_inventaire_id IS NOT NULL)))
            SQL;
        $transition = sprintf($contrainte, "'AJUSTEMENT', 'AJUSTEMENT_INVENTAIRE'");
        $finale = sprintf($contrainte, "'$apres'");
        $this->addSql("ALTER TABLE mouvement_stock DROP CHECK chk_mouvement, MODIFY type VARCHAR(24) NOT NULL, ADD CONSTRAINT chk_mouvement_transition $transition");
        $this->addSql("UPDATE mouvement_stock SET type = '$apres' WHERE type = '$avant'");
        $this->addSql("ALTER TABLE mouvement_stock DROP CHECK chk_mouvement_transition, MODIFY type VARCHAR($largeur) NOT NULL, ADD CONSTRAINT chk_mouvement $finale");
    }
}
