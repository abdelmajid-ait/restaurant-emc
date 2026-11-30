# Modèle de données — restaurant de 60 couverts

Modèle cible au **30 novembre 2026**. Lire aussi les [cinq décisions métier](DECISIONS.md). Le modèle distingue l’offre vendue, la portion préparée et le mouvement qui modifie le stock. Ainsi, un menu vendu une fois peut produire trois services à des heures différentes.

## Relations

Les cardinalités minimales des compositions s’appliquent aux objets validés. Les deux liens facultatifs vers une offre (ou vers un composant de recette) représentent un choix **exclusif**, détaillé ci-dessous.

```mermaid
erDiagram
    CARTE ||--|{ OFFRE_CARTE : propose
    RECETTE |o--o{ OFFRE_CARTE : "plat a la carte"
    MENU |o--o{ OFFRE_CARTE : "formule tarifée"
    MENU ||--|{ ETAPE_MENU : impose
    ETAPE_MENU ||--|{ OPTION_MENU : autorise
    RECETTE ||--o{ OPTION_MENU : "plat proposé"

    UNITE ||--o{ RECETTE : "unité de rendement"
    RECETTE ||--|{ COMPOSANT_RECETTE : contient
    RECETTE |o--o{ COMPOSANT_RECETTE : "base incorporée"
    INGREDIENT |o--o{ COMPOSANT_RECETTE : "ingrédient incorporé"
    UNITE ||--o{ COMPOSANT_RECETTE : mesure
    UNITE ||--o{ INGREDIENT : "unité de stock"

    INGREDIENT ||--o{ PRODUIT_ACHETE : "a pour référence"
    FOURNISSEUR ||--o{ ACHAT : fournit
    ACHAT ||--|{ LIGNE_ACHAT : "détaille"
    PRODUIT_ACHETE ||--o{ LIGNE_ACHAT : "référence reçue"
    PRODUIT_ACHETE ||--o{ MENTION_ALLERGENE : porte
    ALLERGENE ||--o{ MENTION_ALLERGENE : qualifie
    UTILISATEUR |o--o{ PRODUIT_ACHETE : "vérifie la fiche"

    TABLE_SALLE ||--o{ COMMANDE : accueille
    UTILISATEUR ||--o{ COMMANDE : "prend en salle"
    COMMANDE ||--o{ LIGNE_COMMANDE : comprend
    OFFRE_CARTE ||--o{ LIGNE_COMMANDE : "offre vendue"
    LIGNE_COMMANDE ||--|{ PORTION_CUISINE : "envoie en cuisine"
    RECETTE ||--o{ PORTION_CUISINE : "plat choisi"
    OPTION_MENU |o--o{ PORTION_CUISINE : "choix de formule"

    INGREDIENT ||--o{ MOUVEMENT_STOCK : concerne
    UTILISATEUR ||--o{ MOUVEMENT_STOCK : enregistre
    UTILISATEUR ||--o{ INVENTAIRE : effectue
    INVENTAIRE ||--|{ LIGNE_INVENTAIRE : comprend
    INGREDIENT ||--o{ LIGNE_INVENTAIRE : "ingrédient compté"
    LIGNE_ACHAT |o--o| MOUVEMENT_STOCK : "réception"
    PORTION_CUISINE |o--o{ MOUVEMENT_STOCK : consommation
    LIGNE_INVENTAIRE |o--o| MOUVEMENT_STOCK : ajustement
```

## Attributs et contraintes

Chaque entité a un identifiant. Les quantités et coûts utilisent des décimaux à précision fixe, avec davantage de précision pour les coûts par gramme ou millilitre que pour les prix de vente en MAD (deux décimales).

| Domaine | Attributs clés et règles |
|---|---|
| Carte | `CARTE` : nom, début, fin de validité. `OFFRE_CARTE` : carte, prix HT ≥ 0, **soit** recette de type `PLAT` **soit** menu. Le prix appartient à l’offre : un plat peut changer de prix d’une saison à l’autre. |
| Recettes | `RECETTE` : libellé, type `PLAT` ou `BASE`, catégorie, quantité produite et unité de rendement (portions pour un plat). `COMPOSANT_RECETTE` : recette parente, quantité, unité, **soit** ingrédient **soit** autre recette de type `BASE`. Quantités et rendements strictement positifs ; cycles directs et indirects interdits. |
| Menus | `MENU` : libellé. `ETAPE_MENU` : menu, position unique dans le menu, libellé, poids de répartition positif. `OPTION_MENU` : étape et recette de plat, couple unique. Au moins une option par étape publiée. |
| Matières | `UNITE` : symbole unique, dimension, facteur vers l’unité de référence. `INGREDIENT` : nom, unité de stock (`g`, `mL`, `pièce`), seuil de réapprovisionnement, CUMP HT par unité. Les conversions restent dans la même dimension ; aucune équivalence implicite entre poids et volume. |
| Produits et fournisseurs | `PRODUIT_ACHETE` : ingrédient, marque/libellé, code-barres texte unique si connu, contenu par conditionnement en unité de stock, référence utilisable ou retirée. `FOURNISSEUR` : raison sociale, contact. `ACHAT` : fournisseur, référence, date de réception, état. `LIGNE_ACHAT` : produit, quantité livrée, quantité convertie en unité de stock, montant net HT. Seule une réception validée crée une entrée. |
| Allergènes | `ALLERGENE` : code unique, libellé. `MENTION_ALLERGENE` : couple unique produit–allergène, mention `CONTIENT` ou `TRACE`. Le produit porte l’état de l’information (`A_VERIFIER`, `CONFLIT`, `VERIFIE`), la source, les dates de synchronisation et de contrôle, et le validateur éventuel. Une référence retirée de l’achat reste à prendre en compte tant qu’elle peut être utilisée en cuisine. |
| Salle | `UTILISATEUR` : identifiant unique, mot de passe haché, rôle serveur/cuisine/gérant. `TABLE_SALLE` : numéro unique, capacité. `COMMANDE` : table, serveur, couverts entre 1 et la capacité, dates d’ouverture et de clôture, état. Les 60 places se répartissent entre les tables. |
| Vente | `LIGNE_COMMANDE` : commande, offre, **libellé vendu et prix de vente HT figés**. Une ligne représente une unité vendue. `PORTION_CUISINE` : ligne, recette du plat, option si formule, **libellé du plat et part du prix HT figés**, statut, horodatages, **coût matière unitaire HT** (nul au sens SQL avant service, renseigné à `SERVI`). Pour un plat seul, sa part est le prix entier. Pour une formule, exactement une portion par étape, cohérente avec l’option choisie. |
| Journal | `MOUVEMENT_STOCK` : ingrédient, type, quantité signée non nulle, coût unitaire HT figé, date, auteur. Origine selon le type : ligne d’achat (`RECEPTION`, +), portion (`SERVICE`, −), ligne d’inventaire (`AJUSTEMENT_INVENTAIRE`, ±) ou motif obligatoire (`PERTE`, −). Unicité du couple portion–ingrédient pour les services ; au plus une écriture par ligne de réception ou de comptage. |
| Inventaires | `INVENTAIRE` : responsable, instant de comptage, état. `LIGNE_INVENTAIRE` : ingrédient, quantité théorique et ID du dernier mouvement à l’ouverture, quantité comptée ≥ 0 (absente avant saisie) ; couple inventaire–ingrédient unique. L’écart est `comptée − théorique`, sans soustraire les commandes en cours. Si le journal a changé avant validation ou si un ancien brouillon n’a pas de repère, il faut recompter. Seul un écart non nul crée un ajustement. |

## De la recette à la marge : exemple de lecture

1. Une sauce qui donne **1 L** contient **80 g de beurre**. Un plat qui en utilise **50 mL** a besoin de **4 g de beurre** pour cette sauce. On ajoute le beurre utilisé directement et celui des autres bases avant tout contrôle. Seuls les ingrédients sont stockés : la sauce n’est pas débitée une deuxième fois.
2. À la prise de commande, on développe les recettes des portions `EN_ATTENTE`, `EN_PREPARATION`, `PRET` et celles du panier. Un menu est disponible s’il existe un choix complet réalisable ; c’est la combinaison effectivement choisie qui est vérifiée à l’envoi. Pour que les besoins ne changent pas en cours de préparation, la composition et le rendement des recettes sont modifiés entre les services, une fois les portions en cours traitées. Les unités de référence utilisées restent stables.
3. Chaque portion suit `EN_ATTENTE → EN_PREPARATION → PRET → SERVI`, avec annulation possible avant service. À `SERVI`, la transaction verrouille la portion et les ingrédients, contrôle le stock réel, enregistre les consommations, fige le coût de la portion et la marque servie. En cas de rupture, elle ne valide aucune de ces écritures. Voir la décision nº 4 dans le [journal des décisions](DECISIONS.md).
4. Le tableau de bord pourra compter les portions servies et additionner leurs marges, y compris les portions issues de menus. Le calcul historique utilise les **valeurs figées sur les ventes**, jamais les prix, recettes ou CUMP actuels. Les références déjà utilisées sont conservées ; retirer un plat de la carte ne supprime pas ses ventes.
