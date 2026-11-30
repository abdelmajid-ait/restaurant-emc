# Restaurant EMC — carte, cuisine et stocks

**PFE Challenge EMC · Sujet 2.** Application pour un restaurant de 60 couverts : publier une carte saisonnière, prendre en salle une commande de plats ou de menus au choix, suivre chaque portion en cuisine et connaître son coût matière une fois servie.

## Lancement rapide

Depuis le répertoire contenant `docker-compose.yml`, avec Docker et Compose v2 :

```sh
docker compose up --build -d --wait
```

Ouvrir la [carte publique](http://127.0.0.1:8080/carte) ou la [connexion](http://127.0.0.1:8080/connexion). Les comptes `serveur`, `cuisine` et `gerant` partagent un mot de passe de démonstration généré pour cette installation : `docker compose exec app cat /run/restaurant/demo-password`.

Le [guide d’installation](INSTALL.md) détaille les prérequis, les tests, la persistance, la remise à zéro et le dépannage.

## Niveaux atteints

| Niveau | Livraison |
|---|---|
| 1 · Modéliser | Modèle Doctrine, migrations MySQL, catalogue et achats administrables, données de démonstration. |
| 2 · Faire respecter les règles | Recettes et bases, conversions d’unités, réservation à l’envoi, consommation au service, CUMP, pertes et inventaires. |
| 3 · En faire un produit | Espaces protégés pour la salle, la cuisine et le gérant ; commandes par table, suivi des portions et tableau de bord. |
| 4 · S’ouvrir au monde | Recherche Open Food Facts par EAN, contrôle manuel traçable et allergènes par plat et par choix de menu. |
| 5 · Livrer | Apache/PHP et MySQL sous Docker ; migrations automatiques, fixtures sur base vierge, tests sur une base distincte. |

## Architecture

Une application Symfony **7.4 LTS** (PHP **8.2+**) utilise **Twig** pour les vues et **Doctrine ORM / Migrations** pour MySQL **8** (InnoDB, `utf8mb4`). Form, Validator et Security assurent la saisie et le contrôle d’accès. Les quantités et montants sont des chaînes décimales calculées avec BCMath. L’interface utilise des ressources CSS et JavaScript locales.

- **Carte et cuisine :** une recette décrit un plat ou une préparation de base réutilisable. Un menu est vendu une fois ; ses plats choisis sont préparés et servis séparément.
- **Stock et marge :** les portions en attente, en préparation et prêtes réservent leurs ingrédients. L’envoi contrôle tout le panier ; le service débite le stock comptable une seule fois et fige les coûts au CUMP du moment.
- **Documentation :** [modèle de données et diagramme Mermaid](docs/MODELE.md) · [décisions métier datées](docs/DECISIONS.md).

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

Avec Docker, préfixer les commandes PHP ci-dessous par `docker compose exec app`.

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

## Limites de cette livraison

- Le stock est commun au restaurant, sans traçabilité par lot. Les allergènes cumulent donc les références utilisables ; une donnée manquante reste signalée en salle.
- La synchronisation Open Food Facts se déclenche par produit, à la demande du gérant. Les suggestions de réapprovisionnement sont des estimations et ne passent pas de commande fournisseur.
- La livraison Docker sert une démonstration locale. Une mise en exploitation publique demande notamment des accès individuels, du HTTPS et une politique de sauvegarde/restauration.
