<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261130200402 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Créer le catalogue du restaurant, les ventes, les achats et le journal de stock sur MySQL 8.';
    }

    public function isTransactional(): bool
    {
        // Les instructions DDL MySQL provoquent des commits implicites.
        return false;
    }

    public function up(Schema $schema): void
    {
        $this->abortIf(!$this->connection->getDatabasePlatform() instanceof AbstractMySQLPlatform, 'Cette migration cible MySQL 8.');
        $this->addSql('CREATE TABLE achat (reference VARCHAR(80) NOT NULL, date_reception DATETIME NOT NULL, etat VARCHAR(12) NOT NULL, id INT AUTO_INCREMENT NOT NULL, fournisseur_id INT NOT NULL, UNIQUE INDEX UNIQ_26A98456670C757FAEA34913 (fournisseur_id, reference), INDEX IDX_26A98456670C757F (fournisseur_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE allergene (code VARCHAR(30) NOT NULL, id INT AUTO_INCREMENT NOT NULL, nom VARCHAR(120) NOT NULL, UNIQUE INDEX UNIQ_93232AE577153098 (code), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE carte (debut DATE NOT NULL, fin DATE DEFAULT NULL, id INT AUTO_INCREMENT NOT NULL, nom VARCHAR(120) NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE commande (couverts INT NOT NULL, ouverte_le DATETIME NOT NULL, cloturee_le DATETIME DEFAULT NULL, etat VARCHAR(12) NOT NULL, id INT AUTO_INCREMENT NOT NULL, table_salle_id INT NOT NULL, serveur_id INT NOT NULL, INDEX IDX_6EEAA67D4C8D6EE5 (table_salle_id), INDEX IDX_6EEAA67DB8F06499 (serveur_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE composant_recette (quantite NUMERIC(18, 6) NOT NULL, id INT AUTO_INCREMENT NOT NULL, recette_id INT NOT NULL, ingredient_id INT DEFAULT NULL, base_id INT DEFAULT NULL, unite_id INT NOT NULL, INDEX IDX_DBD97D2989312FE9 (recette_id), INDEX IDX_DBD97D29933FE08C (ingredient_id), INDEX IDX_DBD97D296967DF41 (base_id), INDEX IDX_DBD97D29EC4A74AB (unite_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE etape_menu (position INT NOT NULL, poids INT NOT NULL, id INT AUTO_INCREMENT NOT NULL, nom VARCHAR(120) NOT NULL, menu_id INT NOT NULL, UNIQUE INDEX UNIQ_371966E9CCD7E912462CE4F5 (menu_id, position), INDEX IDX_371966E9CCD7E912 (menu_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE fournisseur (contact VARCHAR(180) NOT NULL, id INT AUTO_INCREMENT NOT NULL, nom VARCHAR(120) NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE ingredient (seuil NUMERIC(18, 6) NOT NULL, cump NUMERIC(18, 6) NOT NULL, id INT AUTO_INCREMENT NOT NULL, nom VARCHAR(120) NOT NULL, unite_stock_id INT NOT NULL, INDEX IDX_6BAF787042A8FA03 (unite_stock_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE inventaire (compte_le DATETIME NOT NULL, etat VARCHAR(12) NOT NULL, id INT AUTO_INCREMENT NOT NULL, responsable_id INT NOT NULL, INDEX IDX_338920E053C59D72 (responsable_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE ligne_achat (quantite_livree NUMERIC(18, 6) NOT NULL, montant_ht NUMERIC(12, 2) NOT NULL, quantite_stock NUMERIC(18, 6) DEFAULT NULL, id INT AUTO_INCREMENT NOT NULL, achat_id INT NOT NULL, produit_id INT NOT NULL, INDEX IDX_25056E66FE95D117 (achat_id), INDEX IDX_25056E66F347EFB (produit_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE ligne_commande (libelle_vendu VARCHAR(120) NOT NULL, prix_vendu_ht NUMERIC(12, 2) NOT NULL, id INT AUTO_INCREMENT NOT NULL, commande_id INT NOT NULL, offre_id INT NOT NULL, INDEX IDX_3170B74B82EA2E54 (commande_id), INDEX IDX_3170B74B4CC8505A (offre_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE ligne_inventaire (theorique NUMERIC(18, 6) NOT NULL, comptee NUMERIC(18, 6) NOT NULL, id INT AUTO_INCREMENT NOT NULL, inventaire_id INT NOT NULL, ingredient_id INT NOT NULL, UNIQUE INDEX UNIQ_D025CEFDCE430A85933FE08C (inventaire_id, ingredient_id), INDEX IDX_D025CEFDCE430A85 (inventaire_id), INDEX IDX_D025CEFD933FE08C (ingredient_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE mention_allergene (mention VARCHAR(12) NOT NULL, id INT AUTO_INCREMENT NOT NULL, produit_id INT NOT NULL, allergene_id INT NOT NULL, UNIQUE INDEX UNIQ_5B154987F347EFB4646AB2 (produit_id, allergene_id), INDEX IDX_5B154987F347EFB (produit_id), INDEX IDX_5B1549874646AB2 (allergene_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE menu (id INT AUTO_INCREMENT NOT NULL, nom VARCHAR(120) NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE mouvement_stock (type VARCHAR(12) NOT NULL, quantite NUMERIC(18, 6) NOT NULL, cout_unitaire_ht NUMERIC(18, 6) NOT NULL, date DATETIME NOT NULL, motif VARCHAR(20) DEFAULT NULL, id INT AUTO_INCREMENT NOT NULL, ingredient_id INT NOT NULL, auteur_id INT NOT NULL, ligne_achat_id INT DEFAULT NULL, portion_id INT DEFAULT NULL, ligne_inventaire_id INT DEFAULT NULL, UNIQUE INDEX UNIQ_61E2C8EBA10FC021 (ligne_achat_id), UNIQUE INDEX UNIQ_61E2C8EBC5200BE4 (ligne_inventaire_id), UNIQUE INDEX UNIQ_61E2C8EB162BE352933FE08C (portion_id, ingredient_id), INDEX IDX_61E2C8EB933FE08C (ingredient_id), INDEX IDX_61E2C8EB60BB6FE6 (auteur_id), INDEX IDX_61E2C8EB162BE352 (portion_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE offre_carte (prix_ht NUMERIC(12, 2) NOT NULL, id INT AUTO_INCREMENT NOT NULL, carte_id INT NOT NULL, plat_id INT DEFAULT NULL, menu_id INT DEFAULT NULL, INDEX IDX_EDFE1866C9C7CEB6 (carte_id), INDEX IDX_EDFE1866D73DB560 (plat_id), INDEX IDX_EDFE1866CCD7E912 (menu_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE option_menu (id INT AUTO_INCREMENT NOT NULL, etape_id INT NOT NULL, plat_id INT NOT NULL, UNIQUE INDEX UNIQ_950B90704A8CA2ADD73DB560 (etape_id, plat_id), INDEX IDX_950B90704A8CA2AD (etape_id), INDEX IDX_950B9070D73DB560 (plat_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE portion_cuisine (libelle_plat VARCHAR(120) NOT NULL, part_prix_ht NUMERIC(12, 2) NOT NULL, cout_matiere_ht NUMERIC(18, 6) DEFAULT NULL, statut VARCHAR(16) NOT NULL, envoyee_le DATETIME NOT NULL, commencee_le DATETIME DEFAULT NULL, prete_le DATETIME DEFAULT NULL, servie_le DATETIME DEFAULT NULL, id INT AUTO_INCREMENT NOT NULL, ligne_id INT NOT NULL, plat_id INT NOT NULL, option_menu_id INT DEFAULT NULL, INDEX IDX_68492ED9E564F0BF (statut), INDEX IDX_68492ED95A438E76 (ligne_id), INDEX IDX_68492ED9D73DB560 (plat_id), INDEX IDX_68492ED9D423FE67 (option_menu_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE produit_achete (ean VARCHAR(13) DEFAULT NULL, contenu NUMERIC(18, 6) NOT NULL, utilisable TINYINT NOT NULL, etat_allergenes VARCHAR(16) NOT NULL, source_allergenes VARCHAR(200) DEFAULT NULL, synchronise_le DATETIME DEFAULT NULL, verifie_le DATETIME DEFAULT NULL, id INT AUTO_INCREMENT NOT NULL, nom VARCHAR(120) NOT NULL, ingredient_id INT NOT NULL, validateur_id INT DEFAULT NULL, UNIQUE INDEX UNIQ_9DAF44F967B1C660 (ean), INDEX IDX_9DAF44F9933FE08C (ingredient_id), INDEX IDX_9DAF44F9E57AEF2F (validateur_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE recette (type VARCHAR(4) NOT NULL, categorie VARCHAR(12) DEFAULT NULL, rendement NUMERIC(18, 6) NOT NULL, id INT AUTO_INCREMENT NOT NULL, nom VARCHAR(120) NOT NULL, unite_id INT NOT NULL, INDEX IDX_49BB6390EC4A74AB (unite_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE table_salle (numero INT NOT NULL, capacite INT NOT NULL, id INT AUTO_INCREMENT NOT NULL, UNIQUE INDEX UNIQ_426BB324F55AE19E (numero), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE unite (symbole VARCHAR(12) NOT NULL, dimension VARCHAR(12) NOT NULL, facteur NUMERIC(18, 6) NOT NULL, id INT AUTO_INCREMENT NOT NULL, UNIQUE INDEX UNIQ_1D64C1182B57F8D4 (symbole), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE utilisateur (identifiant VARCHAR(80) NOT NULL, role VARCHAR(20) NOT NULL, password VARCHAR(255) NOT NULL, id INT AUTO_INCREMENT NOT NULL, UNIQUE INDEX UNIQ_1D1C63B3C90409EC (identifiant), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE achat ADD CONSTRAINT FK_26A98456670C757F FOREIGN KEY (fournisseur_id) REFERENCES fournisseur (id)');
        $this->addSql('ALTER TABLE commande ADD CONSTRAINT FK_6EEAA67D4C8D6EE5 FOREIGN KEY (table_salle_id) REFERENCES table_salle (id)');
        $this->addSql('ALTER TABLE commande ADD CONSTRAINT FK_6EEAA67DB8F06499 FOREIGN KEY (serveur_id) REFERENCES utilisateur (id)');
        $this->addSql('ALTER TABLE composant_recette ADD CONSTRAINT FK_DBD97D2989312FE9 FOREIGN KEY (recette_id) REFERENCES recette (id)');
        $this->addSql('ALTER TABLE composant_recette ADD CONSTRAINT FK_DBD97D29933FE08C FOREIGN KEY (ingredient_id) REFERENCES ingredient (id)');
        $this->addSql('ALTER TABLE composant_recette ADD CONSTRAINT FK_DBD97D296967DF41 FOREIGN KEY (base_id) REFERENCES recette (id)');
        $this->addSql('ALTER TABLE composant_recette ADD CONSTRAINT FK_DBD97D29EC4A74AB FOREIGN KEY (unite_id) REFERENCES unite (id)');
        $this->addSql('ALTER TABLE etape_menu ADD CONSTRAINT FK_371966E9CCD7E912 FOREIGN KEY (menu_id) REFERENCES menu (id)');
        $this->addSql('ALTER TABLE ingredient ADD CONSTRAINT FK_6BAF787042A8FA03 FOREIGN KEY (unite_stock_id) REFERENCES unite (id)');
        $this->addSql('ALTER TABLE inventaire ADD CONSTRAINT FK_338920E053C59D72 FOREIGN KEY (responsable_id) REFERENCES utilisateur (id)');
        $this->addSql('ALTER TABLE ligne_achat ADD CONSTRAINT FK_25056E66FE95D117 FOREIGN KEY (achat_id) REFERENCES achat (id)');
        $this->addSql('ALTER TABLE ligne_achat ADD CONSTRAINT FK_25056E66F347EFB FOREIGN KEY (produit_id) REFERENCES produit_achete (id)');
        $this->addSql('ALTER TABLE ligne_commande ADD CONSTRAINT FK_3170B74B82EA2E54 FOREIGN KEY (commande_id) REFERENCES commande (id)');
        $this->addSql('ALTER TABLE ligne_commande ADD CONSTRAINT FK_3170B74B4CC8505A FOREIGN KEY (offre_id) REFERENCES offre_carte (id)');
        $this->addSql('ALTER TABLE ligne_inventaire ADD CONSTRAINT FK_D025CEFDCE430A85 FOREIGN KEY (inventaire_id) REFERENCES inventaire (id)');
        $this->addSql('ALTER TABLE ligne_inventaire ADD CONSTRAINT FK_D025CEFD933FE08C FOREIGN KEY (ingredient_id) REFERENCES ingredient (id)');
        $this->addSql('ALTER TABLE mention_allergene ADD CONSTRAINT FK_5B154987F347EFB FOREIGN KEY (produit_id) REFERENCES produit_achete (id)');
        $this->addSql('ALTER TABLE mention_allergene ADD CONSTRAINT FK_5B1549874646AB2 FOREIGN KEY (allergene_id) REFERENCES allergene (id)');
        $this->addSql('ALTER TABLE mouvement_stock ADD CONSTRAINT FK_61E2C8EB933FE08C FOREIGN KEY (ingredient_id) REFERENCES ingredient (id)');
        $this->addSql('ALTER TABLE mouvement_stock ADD CONSTRAINT FK_61E2C8EB60BB6FE6 FOREIGN KEY (auteur_id) REFERENCES utilisateur (id)');
        $this->addSql('ALTER TABLE mouvement_stock ADD CONSTRAINT FK_61E2C8EBA10FC021 FOREIGN KEY (ligne_achat_id) REFERENCES ligne_achat (id)');
        $this->addSql('ALTER TABLE mouvement_stock ADD CONSTRAINT FK_61E2C8EB162BE352 FOREIGN KEY (portion_id) REFERENCES portion_cuisine (id)');
        $this->addSql('ALTER TABLE mouvement_stock ADD CONSTRAINT FK_61E2C8EBC5200BE4 FOREIGN KEY (ligne_inventaire_id) REFERENCES ligne_inventaire (id)');
        $this->addSql('ALTER TABLE offre_carte ADD CONSTRAINT FK_EDFE1866C9C7CEB6 FOREIGN KEY (carte_id) REFERENCES carte (id)');
        $this->addSql('ALTER TABLE offre_carte ADD CONSTRAINT FK_EDFE1866D73DB560 FOREIGN KEY (plat_id) REFERENCES recette (id)');
        $this->addSql('ALTER TABLE offre_carte ADD CONSTRAINT FK_EDFE1866CCD7E912 FOREIGN KEY (menu_id) REFERENCES menu (id)');
        $this->addSql('ALTER TABLE option_menu ADD CONSTRAINT FK_950B90704A8CA2AD FOREIGN KEY (etape_id) REFERENCES etape_menu (id)');
        $this->addSql('ALTER TABLE option_menu ADD CONSTRAINT FK_950B9070D73DB560 FOREIGN KEY (plat_id) REFERENCES recette (id)');
        $this->addSql('ALTER TABLE portion_cuisine ADD CONSTRAINT FK_68492ED95A438E76 FOREIGN KEY (ligne_id) REFERENCES ligne_commande (id)');
        $this->addSql('ALTER TABLE portion_cuisine ADD CONSTRAINT FK_68492ED9D73DB560 FOREIGN KEY (plat_id) REFERENCES recette (id)');
        $this->addSql('ALTER TABLE portion_cuisine ADD CONSTRAINT FK_68492ED9D423FE67 FOREIGN KEY (option_menu_id) REFERENCES option_menu (id)');
        $this->addSql('ALTER TABLE produit_achete ADD CONSTRAINT FK_9DAF44F9933FE08C FOREIGN KEY (ingredient_id) REFERENCES ingredient (id)');
        $this->addSql('ALTER TABLE produit_achete ADD CONSTRAINT FK_9DAF44F9E57AEF2F FOREIGN KEY (validateur_id) REFERENCES utilisateur (id)');
        $this->addSql('ALTER TABLE recette ADD CONSTRAINT FK_49BB6390EC4A74AB FOREIGN KEY (unite_id) REFERENCES unite (id)');
        $this->addSql('ALTER TABLE unite ADD CONSTRAINT chk_facteur CHECK (facteur > 0)');
        $this->addSql('ALTER TABLE ingredient ADD CONSTRAINT chk_valeur_ingredient CHECK (seuil >= 0 AND cump >= 0)');
        $this->addSql('ALTER TABLE produit_achete ADD CONSTRAINT chk_conditionnement CHECK (contenu > 0)');
        $this->addSql("ALTER TABLE recette ADD CONSTRAINT chk_recette CHECK (rendement > 0 AND ((type = 'PLAT' AND categorie IS NOT NULL) OR (type = 'BASE' AND categorie IS NULL)))");
        $this->addSql('ALTER TABLE composant_recette ADD CONSTRAINT chk_composant CHECK (quantite > 0 AND ((base_id IS NULL) <> (ingredient_id IS NULL)) AND (base_id IS NULL OR base_id <> recette_id))');
        $this->addSql('ALTER TABLE offre_carte ADD CONSTRAINT chk_offre CHECK (prix_ht >= 0 AND ((plat_id IS NULL) <> (menu_id IS NULL)))');
        $this->addSql('ALTER TABLE etape_menu ADD CONSTRAINT chk_etape CHECK (position > 0 AND poids > 0)');
        $this->addSql('ALTER TABLE ligne_achat ADD CONSTRAINT chk_livraison CHECK (quantite_livree > 0 AND montant_ht >= 0 AND (quantite_stock IS NULL OR quantite_stock > 0))');
        $this->addSql('ALTER TABLE ligne_inventaire ADD CONSTRAINT chk_comptage CHECK (comptee >= 0 AND theorique >= 0)');
        $this->addSql('ALTER TABLE table_salle ADD CONSTRAINT chk_capacite CHECK (numero > 0 AND capacite BETWEEN 1 AND 60)');
        $this->addSql("ALTER TABLE portion_cuisine ADD CONSTRAINT chk_service CHECK ((statut = 'SERVI') = (cout_matiere_ht IS NOT NULL) AND (statut = 'SERVI') = (servie_le IS NOT NULL))");
        $this->addSql("ALTER TABLE mouvement_stock ADD CONSTRAINT chk_mouvement CHECK (cout_unitaire_ht >= 0 AND quantite <> 0 AND ((ligne_achat_id IS NOT NULL) + (portion_id IS NOT NULL) + (ligne_inventaire_id IS NOT NULL) + (motif IS NOT NULL)) = 1 AND ((type = 'RECEPTION' AND ligne_achat_id IS NOT NULL AND quantite > 0) OR (type = 'SERVICE' AND portion_id IS NOT NULL AND quantite < 0) OR (type = 'PERTE' AND motif IS NOT NULL AND quantite < 0) OR (type = 'AJUSTEMENT' AND ligne_inventaire_id IS NOT NULL)))");
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE achat DROP FOREIGN KEY FK_26A98456670C757F');
        $this->addSql('ALTER TABLE commande DROP FOREIGN KEY FK_6EEAA67D4C8D6EE5');
        $this->addSql('ALTER TABLE commande DROP FOREIGN KEY FK_6EEAA67DB8F06499');
        $this->addSql('ALTER TABLE composant_recette DROP FOREIGN KEY FK_DBD97D2989312FE9');
        $this->addSql('ALTER TABLE composant_recette DROP FOREIGN KEY FK_DBD97D29933FE08C');
        $this->addSql('ALTER TABLE composant_recette DROP FOREIGN KEY FK_DBD97D296967DF41');
        $this->addSql('ALTER TABLE composant_recette DROP FOREIGN KEY FK_DBD97D29EC4A74AB');
        $this->addSql('ALTER TABLE etape_menu DROP FOREIGN KEY FK_371966E9CCD7E912');
        $this->addSql('ALTER TABLE ingredient DROP FOREIGN KEY FK_6BAF787042A8FA03');
        $this->addSql('ALTER TABLE inventaire DROP FOREIGN KEY FK_338920E053C59D72');
        $this->addSql('ALTER TABLE ligne_achat DROP FOREIGN KEY FK_25056E66FE95D117');
        $this->addSql('ALTER TABLE ligne_achat DROP FOREIGN KEY FK_25056E66F347EFB');
        $this->addSql('ALTER TABLE ligne_commande DROP FOREIGN KEY FK_3170B74B82EA2E54');
        $this->addSql('ALTER TABLE ligne_commande DROP FOREIGN KEY FK_3170B74B4CC8505A');
        $this->addSql('ALTER TABLE ligne_inventaire DROP FOREIGN KEY FK_D025CEFDCE430A85');
        $this->addSql('ALTER TABLE ligne_inventaire DROP FOREIGN KEY FK_D025CEFD933FE08C');
        $this->addSql('ALTER TABLE mention_allergene DROP FOREIGN KEY FK_5B154987F347EFB');
        $this->addSql('ALTER TABLE mention_allergene DROP FOREIGN KEY FK_5B1549874646AB2');
        $this->addSql('ALTER TABLE mouvement_stock DROP FOREIGN KEY FK_61E2C8EB933FE08C');
        $this->addSql('ALTER TABLE mouvement_stock DROP FOREIGN KEY FK_61E2C8EB60BB6FE6');
        $this->addSql('ALTER TABLE mouvement_stock DROP FOREIGN KEY FK_61E2C8EBA10FC021');
        $this->addSql('ALTER TABLE mouvement_stock DROP FOREIGN KEY FK_61E2C8EB162BE352');
        $this->addSql('ALTER TABLE mouvement_stock DROP FOREIGN KEY FK_61E2C8EBC5200BE4');
        $this->addSql('ALTER TABLE offre_carte DROP FOREIGN KEY FK_EDFE1866C9C7CEB6');
        $this->addSql('ALTER TABLE offre_carte DROP FOREIGN KEY FK_EDFE1866D73DB560');
        $this->addSql('ALTER TABLE offre_carte DROP FOREIGN KEY FK_EDFE1866CCD7E912');
        $this->addSql('ALTER TABLE option_menu DROP FOREIGN KEY FK_950B90704A8CA2AD');
        $this->addSql('ALTER TABLE option_menu DROP FOREIGN KEY FK_950B9070D73DB560');
        $this->addSql('ALTER TABLE portion_cuisine DROP FOREIGN KEY FK_68492ED95A438E76');
        $this->addSql('ALTER TABLE portion_cuisine DROP FOREIGN KEY FK_68492ED9D73DB560');
        $this->addSql('ALTER TABLE portion_cuisine DROP FOREIGN KEY FK_68492ED9D423FE67');
        $this->addSql('ALTER TABLE produit_achete DROP FOREIGN KEY FK_9DAF44F9933FE08C');
        $this->addSql('ALTER TABLE produit_achete DROP FOREIGN KEY FK_9DAF44F9E57AEF2F');
        $this->addSql('ALTER TABLE recette DROP FOREIGN KEY FK_49BB6390EC4A74AB');
        $this->addSql('DROP TABLE achat');
        $this->addSql('DROP TABLE allergene');
        $this->addSql('DROP TABLE carte');
        $this->addSql('DROP TABLE commande');
        $this->addSql('DROP TABLE composant_recette');
        $this->addSql('DROP TABLE etape_menu');
        $this->addSql('DROP TABLE fournisseur');
        $this->addSql('DROP TABLE ingredient');
        $this->addSql('DROP TABLE inventaire');
        $this->addSql('DROP TABLE ligne_achat');
        $this->addSql('DROP TABLE ligne_commande');
        $this->addSql('DROP TABLE ligne_inventaire');
        $this->addSql('DROP TABLE mention_allergene');
        $this->addSql('DROP TABLE menu');
        $this->addSql('DROP TABLE mouvement_stock');
        $this->addSql('DROP TABLE offre_carte');
        $this->addSql('DROP TABLE option_menu');
        $this->addSql('DROP TABLE portion_cuisine');
        $this->addSql('DROP TABLE produit_achete');
        $this->addSql('DROP TABLE recette');
        $this->addSql('DROP TABLE table_salle');
        $this->addSql('DROP TABLE unite');
        $this->addSql('DROP TABLE utilisateur');
    }
}
