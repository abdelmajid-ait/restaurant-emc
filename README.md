# Restaurant EMC — carte, cuisine et stocks

**PFE Challenge EMC · Sujet 2.** Application pour un restaurant de 60 couverts : publier une carte saisonnière, prendre en salle une commande de plats ou de menus au choix, suivre chaque portion en cuisine et connaître son coût matière une fois servie.

**État : étape 1, partie A — initialisation et conception.** Le noyau Symfony démarre, les dépendances et l’environnement PHPUnit sont installés. Le modèle et les règles sont documentés. Les entités, migrations métier, données de démonstration, écrans et tests métier restent à réaliser ; aucun niveau fonctionnel n’est encore revendiqué.

## Architecture

Une application Symfony **7.4 LTS** (PHP **8.2+**) utilise **Twig** pour les vues et **Doctrine ORM / Migrations** pour MySQL **8** (InnoDB, `utf8mb4`). Form, Validator et Security serviront la saisie et les rôles ; HttpClient et Serializer permettront de consulter Open Food Facts par code-barres. MakerBundle, DoctrineFixturesBundle et PHPUnit sont des dépendances de développement.

- **Carte et cuisine :** une recette décrit un plat ou une préparation de base réutilisable. Un menu est vendu une fois ; ses plats choisis sont préparés et servis séparément.
- **Stock et marge :** le disponible tient compte des portions en cours. Le passage à `SERVI` débite les ingrédients en transaction et fige le coût matière. La marge d’une vente passée reste lisible même si la carte ou les prix d’achat changent.
- **Documentation :** [modèle de données et diagramme Mermaid](docs/MODELE.md) · [décisions métier datées](docs/DECISIONS.md).

## Lancer le squelette en développement

Prérequis : PHP 8.2 ou supérieur avec `pdo_mysql`, les extensions XML/DOM et `mbstring`, Composer 2, et un serveur MySQL 8 pour les futures opérations de données. La console et l’écran d’accueil de développement peuvent être vérifiés sans base peuplée.

1. Sur un nouveau clone, copier `.env.example` vers `.env.local` (`Copy-Item .env.example .env.local` sous PowerShell, `cp .env.example .env.local` sous Linux/macOS).
2. Dans `.env.local`, renseigner `APP_SECRET` avec une valeur générée par `php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"`. Adapter `DATABASE_URL` au compte local et à la version exacte de MySQL 8 ; les caractères spéciaux du mot de passe doivent être encodés pour une URL. `.env.local` est ignoré par Git.
3. Depuis la racine du dépôt :

   ```sh
   composer install
   php bin/console about
   php -S 127.0.0.1:8000 -t public
   ```

   Ouvrir <http://127.0.0.1:8000/>. En mode `dev`, Symfony affiche son accueil avec un statut HTTP 404 tant qu’aucune route `/` n’est définie. À cette étape il n’y a encore aucune migration à exécuter.

## Vérifier l’installation

```sh
composer validate --strict
composer check-platform-reqs
php bin/console lint:container
php bin/phpunit --list-tests
```

La liste des tests est vide à cette étape. Les tests métier iront dans `tests/` et s’exécuteront avec `php bin/phpunit`.
