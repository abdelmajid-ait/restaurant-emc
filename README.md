# Restaurant EMC — carte, cuisine et stocks

**PFE Challenge EMC · Sujet 2.** Application pour un restaurant de 60 couverts : publier une carte saisonnière, prendre en salle une commande de plats ou de menus au choix, suivre chaque portion en cuisine et connaître son coût matière une fois servie.

**Niveau 4 — S’ouvrir au monde.** La [carte du jour](http://127.0.0.1:8000/carte) affiche les allergènes des plats et de chaque choix de menu. Le gérant peut rechercher un produit acheté sur Open Food Facts par son code-barres et vérifier les mentions sur l’étiquette. En service, la salle, la cuisine et le tableau de bord continuent d’utiliser les mêmes données de commande et de stock.

## Architecture

Une application Symfony **7.4 LTS** (PHP **8.2+**) utilise **Twig** pour les vues et **Doctrine ORM / Migrations** pour MySQL **8** (InnoDB, `utf8mb4`). Form, Validator et Security assurent la saisie et le contrôle d’accès. Les quantités et montants sont des chaînes décimales calculées avec BCMath. L’interface utilise des ressources CSS et JavaScript locales.

- **Carte et cuisine :** une recette décrit un plat ou une préparation de base réutilisable. Un menu est vendu une fois ; ses plats choisis sont préparés et servis séparément.
- **Stock et marge :** les portions en attente, en préparation et prêtes réservent leurs ingrédients. L’envoi contrôle tout le panier ; le service débite le stock comptable une seule fois et fige les coûts au CUMP du moment.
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

   Ouvrir <http://127.0.0.1:8000/>. Les trois comptes utilisent le `DEMO_PASSWORD` choisi lors du chargement. Au démarrage suivant, seule la commande du serveur PHP est nécessaire.

Le jeu initial contient **50 ingrédients et références**, quatre fournisseurs et leurs bons validés, cinq préparations, vingt plats, deux menus, treize tables (60 places), quatre commandes et un comptage physique. Dans **Réceptions d’achats**, consulter un bon validé ; dans **Menus composés**, ouvrir « Menu complet » pour voir ses trois étapes pondérées.

## Parcours web

| Compte | Écran | Parcours |
|---|---|---|
| `serveur` | `/salle` → `/salle/commandes/{id}` | Ouvrir une table libre dans la limite des places ou reprendre sa commande. Ajouter les plats ou les menus (un choix par étape), retirer un article, envoyer tout le panier. Actualiser le suivi puis clôturer pour libérer la table. |
| `cuisine` | `/cuisine` | Traiter les bons par statut, puis par table, les plus anciens en premier. Commencer, marquer prête, confirmer le service. Les portions actives restent visibles d’un jour sur l’autre ; les portions servies aujourd’hui ont leur colonne. Les ingrédients en déficit sont signalés sur les portions concernées. |
| `gerant` | `/admin` et `/tableau-de-bord` | Gérer le catalogue et les achats, accéder aux deux espaces opérationnels et consulter les marges et les deux classements (volumes et recettes HT) sur toutes les portions servies. |

Le panier est un brouillon de la session pour une commande. La carte du jour tient compte des dates inclusives de chaque carte ; la disponibilité affichée tient compte des articles déjà au panier. À l’envoi, le stock est revérifié sous verrou : en cas de refus, le brouillon reste modifiable et aucune portion n’est créée. Chaque confirmation de service débite les ingrédients une seule fois.

Le tableau de bord utilise les prix répartis et les coûts historiques des portions, y compris pour un menu partiellement servi. Une suggestion apparaît si le **disponible** est strictement inférieur au seuil : `quantité suggérée = seuil − disponible`. Elle exprime un besoin en unité de stock, pas une commande fournisseur.

### Allergènes : du produit à la carte

Dans **Back-office → Produits achetés**, ouvrir la colonne **Allergènes**. **Synchroniser depuis Open Food Facts** interroge l’[API produits v2](https://openfoodfacts.github.io/openfoodfacts-server/api/) avec l’EAN de la référence. La fiche indique le résultat, la date, les mentions et les éventuels tags à interpréter. Le seul EAN des fixtures est un code de démonstration : pour une recherche réelle, saisir le code imprimé sur le produit concerné. Données Open Food Facts sous [ODbL](https://opendatacommons.org/licenses/odbl/1-0/).

Un relevé externe n’est pas une validation. Si la fiche est introuvable, incomplète ou indisponible, les mentions connues restent affichées avec **« Information à confirmer »**. Une divergence avec l’étiquette signale un conflit. Le gérant peut ajouter au référentiel un allergène indiqué par le fournisseur, corriger chaque mention et confirmer sa lecture en renseignant la source. La fiche conserve le dernier contrôle (source, date, validateur et mentions) séparément du dernier relevé externe. Changer d’EAN exige un nouveau contrôle.

`/carte` est consultable sans connexion. La carte publique, la prise de commande et les fiches de recettes lisent les données locales, même si l’API est indisponible. Sans suivi par lot, elles cumulent toutes les références utilisables en cuisine, y compris dans les bases imbriquées. **Contient** prime sur **Traces possibles** pour le même allergène. Un ingrédient sans référence utilisable ou un seul produit non vérifié suffit à signaler l’incertitude ; les menus la détaillent par option.

## Utiliser les règles de stock en console

`php bin/console app:stock:disponibilite` affiche les ID des offres, leur disponibilité et les options autorisées par étape. Un menu est disponible si au moins une combinaison complète tient dans le stock disponible. Pour ajouter des portions à une commande ouverte puis en servir une :

```text
php bin/console app:commande:envoyer <commande> <offre-plat> <offre-menu>:<option-entree>,<option-plat>
php bin/console app:cuisine:portion <portion> EN_PREPARATION cuisine
php bin/console app:cuisine:portion <portion> PRET cuisine
php bin/console app:cuisine:portion <portion> SERVI serveur
```

L’envoi renvoie les ID des portions. Répéter une offre dans le panier commande deux exemplaires. La transition `ANNULE` libère la réservation d’une portion non servie. Les quantités sont cumulées à travers les bases puis arrondies par excès au millionième d’unité, par ingrédient et par portion. Les écritures verrouillent les ingrédients par ID croissant ; la connexion MySQL en `READ COMMITTED` permet de relire les réservations après une attente de verrou.

**Pertes et comptages physiques** (quantités décimales avec un point) :

```text
php bin/console app:stock:perte base <id-base> 0.25 L CASSE gerant
php bin/console app:stock:perte ingredient <id-ingredient> 100 g PEREMPTION gerant
php bin/console app:inventaire ouvrir gerant <id-ingredient> [autres-id...]
php bin/console app:inventaire saisir <id-inventaire> <id-ingredient>=<quantite> [...]
php bin/console app:inventaire consulter <id-inventaire>
php bin/console app:inventaire valider <id-inventaire>
```

Ouvrir l’inventaire **avant** de compter. La saisie accepte zéro, affiche les écarts et ne modifie pas le stock. Si un ingrédient a bougé, même sans changement de solde, la validation de l’ensemble est refusée. `app:inventaire recompter <id-inventaire>` reprend le théorique et efface les anciennes saisies pour un nouveau comptage. Une perte (`CASSE`, `PEREMPTION` ou `ERREUR_CUISINE`) ou une correction physique peut laisser des réservations à découvert : `app:stock:disponibilite` signale alors les portions concernées. Aucun stock négatif ni annulation automatique.

## Vérifier l’installation

```sh
composer validate --strict
composer check-platform-reqs
php bin/console lint:container
php bin/console lint:twig
php bin/console doctrine:schema:validate
```

### Exécuter PHPUnit sur MySQL 8

Renseigner `DATABASE_URL` dans `.env.test.local` (ou dans l’environnement du processus). Il s’agit de l’URL de base **sans** suffixe `_test` : Symfony ne lit pas `.env.local` en environnement `test` et Doctrine ajoute `_test` au nom de base. Le compte MySQL doit avoir accès à cette base de test. Depuis `restaurant-emc/` :

```sh
php bin/console doctrine:database:create --env=test --if-not-exists
php bin/console doctrine:migrations:migrate --env=test --no-interaction
php bin/phpunit
```

Les tests construisent leurs propres recettes, réceptions et commandes ; aucune fixture de démonstration ni mot de passe n’est nécessaire. Le test de concurrence ouvre deux connexions InnoDB distinctes pour vérifier la réservation du dernier stock et la double confirmation du service. Pour les seuls parcours HTTP, lancer `php bin/phpunit tests/Functional`. Les tests Open Food Facts utilisent `MockHttpClient` et ne nécessitent aucun accès réseau externe.
