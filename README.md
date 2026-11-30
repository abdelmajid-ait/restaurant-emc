# Restaurant EMC — carte, cuisine et stocks

**PFE Challenge EMC · Sujet 2.** Application pour un restaurant de 60 couverts : publier une carte saisonnière, prendre en salle une commande de plats ou de menus au choix, suivre chaque portion en cuisine et connaître son coût matière une fois servie.

**Niveau 1 — Modéliser.** Les 23 entités Doctrine, la migration MySQL et le back-office sont opérationnels. Le gérant peut gérer les ingrédients, conditionnements, fournisseurs, réceptions, recettes, menus, cartes, tarifs, tables et utilisateurs. Une réception reste modifiable en brouillon ; sa validation enregistre les entrées de stock et recalcule les coûts moyens dans une transaction.

## Architecture

Une application Symfony **7.4 LTS** (PHP **8.2+**) utilise **Twig** pour les vues et **Doctrine ORM / Migrations** pour MySQL **8** (InnoDB, `utf8mb4`). Form, Validator et Security assurent la saisie et le contrôle d’accès. Les quantités et montants sont des chaînes décimales calculées avec BCMath. L’interface utilise des ressources CSS et JavaScript locales.

- **Carte et cuisine :** une recette décrit un plat ou une préparation de base réutilisable. Un menu est vendu une fois ; ses plats choisis sont préparés et servis séparément.
- **Stock et marge :** les commandes de démonstration contiennent des portions en cours et servies. Ces dernières conservent leur coût matière et leurs consommations. Le parcours de prise de commande, le service sous verrou et leurs tests automatisés relèvent de l’étape suivante.
- **Documentation :** [modèle de données et diagramme Mermaid](docs/MODELE.md) · [décisions métier datées](docs/DECISIONS.md).

## Lancer en développement

Prérequis : PHP 8.2+ avec `pdo_mysql`, `bcmath`, XML/DOM et `mbstring`, Composer 2, MySQL 8.0.16+ (contraintes `CHECK`) ou 8.4. Prévoir une base dédiée à la démonstration et un compte MySQL autorisé sur cette base.

1. Sur un nouveau clone, copier `.env.example` vers `.env.local` (`Copy-Item .env.example .env.local` sous PowerShell, `cp .env.example .env.local` sous Linux/macOS).
2. Dans `.env.local`, renseigner `APP_SECRET` avec une valeur générée par `php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"`. Adapter `DATABASE_URL` au compte local et à la version exacte de MySQL ; les caractères spéciaux du mot de passe doivent être encodés pour une URL. Choisir aussi `DEMO_PASSWORD` (12 caractères minimum). `.env.local` est ignoré par Git.
3. Depuis la racine du dépôt, pour **une nouvelle base vide** :

   ```sh
   composer install
   php bin/console doctrine:database:create --if-not-exists
   php bin/console doctrine:migrations:migrate --no-interaction
   php bin/console doctrine:fixtures:load --append --no-interaction
   php -S 127.0.0.1:8000 -t public
   ```

   Ouvrir <http://127.0.0.1:8000/admin> et se connecter avec **`gerant`**. Les deux autres comptes, **`serveur`** et **`cuisine`**, accèdent à leur page de compte ; seul le gérant accède au back-office. Les trois utilisent le `DEMO_PASSWORD` choisi lors du chargement. Au démarrage suivant, seule la commande du serveur PHP est nécessaire.

Le jeu initial contient **50 ingrédients et références**, quatre fournisseurs et leurs bons validés, cinq préparations, vingt plats, deux menus, treize tables (60 places), quatre commandes et un comptage physique. Dans **Réceptions d’achats**, consulter un bon validé ; dans **Menus composés**, ouvrir « Menu complet » pour voir ses trois étapes pondérées.

## Vérifier l’installation

```sh
composer validate --strict
composer check-platform-reqs
php bin/console lint:container
php bin/console lint:twig
php bin/console doctrine:schema:validate
```

Les tests PHPUnit des règles de stock et du service sont prévus au niveau 2. Les écrans opérationnels salle/cuisine, Open Food Facts et la livraison Docker suivront aux niveaux suivants.
