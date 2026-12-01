# Installer Restaurant EMC

## 1. Prérequis

- Docker Desktop en mode **conteneurs Linux**, ou Docker Engine sous Linux avec le plugin **Docker Compose v2** (commande `docker compose up --wait`). Vérifier avec `docker version` et `docker compose version`.
- Un accès Internet au premier lancement pour les images et les dépendances Composer, et un port HTTP local libre (par défaut **8080**). PHP, Composer et MySQL sont fournis par les conteneurs.
- Ouvrir un terminal **dans le dossier qui contient `docker-compose.yml`**. Si le projet n’est pas déjà sur la machine, copier l’URL de clonage HTTPS depuis le bouton **Code** du dépôt GitHub, puis remplacer `URL_DU_DEPOT` par cette URL :

  ```sh
  git clone URL_DU_DEPOT restaurant-emc
  cd restaurant-emc
  ```

## 2. Construire et lancer en une commande

```sh
docker compose up --build -d --wait
```

Aucun fichier `.env.local` à créer. Le service `configuration` génère les secrets dans des volumes locaux puis se termine : `Exited (0)` est normal. MySQL **8.4** initialise `restaurant_emc` et la base distincte `restaurant_emc_test`. Le service `app` attend que MySQL accepte une requête avec le compte applicatif, applique les migrations puis démarre **Apache / PHP 8.3 / Symfony 7.4**. `--wait` rend la main quand la carte répond en HTTP.

À chaque démarrage d’`app`, `app:demo:installer` sérialise l’installation par un verrou MySQL. Après les migrations, il charge les fixtures Doctrine avec `--append` dans une transaction **uniquement si les tables métier sont vides** (le référentiel d’allergènes fourni par migration est attendu). Une base déjà peuplée conserve ses comptes, ses commandes et son stock. Il n’y a pas de purge au démarrage.

## 3. Accéder à la démonstration

La [carte du jour](http://127.0.0.1:8080/carte) est publique. Pour les espaces de travail, ouvrir [la page de connexion](http://127.0.0.1:8080/connexion). Afficher dans son terminal le **mot de passe initial** commun aux trois comptes :

```sh
docker compose exec app cat /run/restaurant/demo-password
```

| Identifiant | Arrivée après connexion | Exemple à vérifier |
|---|---|---|
| `serveur` | `/salle` | Reprendre une table ouverte et composer un menu étape par étape. |
| `cuisine` | `/cuisine` | Voir les portions en attente ou en préparation et leurs choix de menu. |
| `gerant` | `/admin` | Consulter les produits achetés et leurs allergènes, ou ouvrir `/tableau-de-bord`. |

Sur une démo neuve, la carte propose **20 plats et 2 menus** ; le tableau de bord compte **8 portions servies** pour **444,00 MAD HT**. Les dates des commandes sont relatives au jour du premier chargement. Seul le site est publié sur la boucle locale ; MySQL est joignable par le nom `db` sur le réseau Compose.

## 4. Tester et diagnostiquer

Depuis le même dossier, préparer le schéma **de test** et exécuter PHPUnit :

```sh
docker compose exec -e APP_ENV=test app php bin/console doctrine:migrations:migrate --no-interaction
docker compose exec -e APP_ENV=test app php bin/phpunit
```

Doctrine ajoute le suffixe `_test` en environnement `test`. PHPUnit crée les données de ses scénarios et l’API Open Food Facts est simulée. Pour les seuls parcours web, ajouter `tests/Functional` à la commande PHPUnit.

| Besoin | Commande |
|---|---|
| État des services, y compris l’initialisation | `docker compose ps -a` |
| Journaux de démarrage | `docker compose logs --tail=100 configuration db app` |
| Suivre le journal web | `docker compose logs -f app` |
| Migrations appliquées | `docker compose exec app php bin/console doctrine:migrations:status` |
| Concordance des entités et du schéma | `docker compose exec app php bin/console doctrine:schema:validate` |
| Relancer migrations et vérification des fixtures | `docker compose exec app php bin/console app:demo:installer --env=dev --no-debug --no-interaction` |

**Vérification du 1er décembre 2026 :** sur un clone sans `vendor/` ni `.env.local`, avec des volumes neufs, le lancement a appliqué les 3 migrations. Les trois comptes ont ouvert leur espace par HTTP et PHPUnit a réussi **67 tests, 516 assertions** sur MySQL 8.4.13. Sur une installation jetable, une perte saisie après les fixtures a été conservée au redémarrage ; la remise à zéro a reproduit le jeu initial.

## 5. Arrêter, reprendre ou repartir de zéro

- **Conserver les données :** `docker compose down`. Pour reprendre, `docker compose up -d --wait`. Après une mise à jour du dépôt, reprendre avec `docker compose up --build -d --wait` pour reconstruire l’image et appliquer les nouvelles migrations.
- Pour vérifier la persistance depuis l’interface, modifier le contact d’un fournisseur avec `gerant`, arrêter et reprendre avec les commandes ci-dessus, puis rouvrir sa fiche.
- Les volumes `mysql_data` (bases), `configuration` (accès applicatifs et mot de passe de démo) et `mysql_admin` (accès administrateur de MySQL) appartiennent au projet Compose. Conserver ces volumes ensemble ; utiliser le même nom de projet, notamment si le dossier est renommé ou si `-p` est utilisé.
- **Réinitialisation volontaire d’une installation jetable :** les commandes suivantes suppriment **les deux bases et les secrets du projet courant**, puis recréent les fixtures et un **nouveau** mot de passe. Ne les utiliser que si ces données peuvent être perdues.

  ```sh
  docker compose down --volumes
  docker compose up --build -d --wait
  ```

## Dépannage courant

| Symptôme | Que vérifier ? |
|---|---|
| Docker ne répond pas ou `--wait` est inconnu | Démarrer Docker, sélectionner le moteur Linux et vérifier qu’il s’agit du plugin Compose v2 à jour. |
| Le port 8080 est occupé | Créer `.env.docker.local` avec `HTTP_PORT=8081` puis lancer `docker compose --env-file .env.docker.local up --build -d --wait`. Ouvrir `http://127.0.0.1:8081` et utiliser le même `--env-file` pour ce projet. |
| Échec de téléchargement au premier build | Vérifier l’accès de Docker à Docker Hub, aux paquets Debian et à Packagist/GitHub, puis relancer la commande de lancement. Les volumes sont conservés. |
| `db` ou `app` ne devient pas `healthy` | Lire `docker compose logs --tail=100 db app configuration`. Vérifier l’espace disque et que les volumes d’accès correspondent à la base. Une erreur de migration interrompt le démarrage avant l’ouverture du site. |
| Le mot de passe initial ne fonctionne pas | Vérifier le projet Compose et l’identifiant. Une modification de mot de passe en back-office est conservée ; le fichier contient uniquement le mot de passe des fixtures initiales. |
| Open Food Facts ne trouve pas le produit | L’EAN des fixtures est fictif. Pour une recherche réelle, saisir le code de l’étiquette. En cas d’indisponibilité de l’API, la carte reste consultable avec les mentions connues. |

### Variante : développement sans Docker

Avec PHP 8.2+, `pdo_mysql`, `bcmath`, DOM/XML, `mbstring`, Composer 2 et MySQL 8.0.16+ ou 8.4, copier `.env.example` vers `.env` avant d’installer les dépendances. Dans `.env.local`, renseigner `APP_SECRET` (générer avec `php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"`), `DEMO_PASSWORD` (12 caractères minimum) et `DATABASE_URL` pour une base dédiée. Encoder les caractères spéciaux des identifiants dans l’URL. Depuis la racine :

```sh
composer install
php bin/console doctrine:database:create --if-not-exists
php bin/console app:demo:installer --env=dev --no-interaction
php -S 127.0.0.1:8000 -t public
```

Pour PHPUnit en natif, Symfony ignore `.env.local` : renseigner un `APP_SECRET` de test et `DATABASE_URL` **sans suffixe** dans `.env.test.local`. Le compte MySQL doit avoir accès à la base suffixée `_test`. La créer avec `php bin/console doctrine:database:create --env=test --if-not-exists` si elle n’a pas déjà été créée par l’administrateur, appliquer `php bin/console doctrine:migrations:migrate --env=test --no-interaction`, puis lancer `php bin/phpunit`.
