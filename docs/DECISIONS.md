# Décisions métier — Sujet 2 : restaurant

Décisions du **30 novembre 2026**. Périmètre : un restaurant de 60 couverts, un stock commun, des montants en MAD hors taxes. Le [modèle de données](MODELE.md) traduit ces décisions ; leur implémentation vient après le squelette.

## 1. Le coût d’un plat déjà servi change-t-il ? Non.

À la prise de commande, la ligne de vente conserve le libellé et le prix HT acceptés. Chaque portion garde le libellé du plat choisi et sa part du prix. Au passage à `SERVI`, elle reçoit son **coût matière unitaire définitif** : pour chaque ingrédient, quantité réellement imputée à cette portion × coût unitaire moyen pondéré (CUMP) à cet instant. Ce coût est absent, et non égal à zéro, avant le service.

Une réception recalcule le CUMP : `(valeur du stock restant + montant HT reçu) / (quantité restante + quantité reçue)`, dans l’unité de stock. La première entrée valorisée fournit le coût initial. Les sorties gardent leur coût unitaire et ne changent pas la moyenne. Une variation ultérieure du prix du beurre, du tarif ou de la recette ne modifie aucune vente servie. Sa marge matière se lit directement : part du prix HT figée − coût matière figé. Ces instantanés évitent de versionner recettes et menus.

## 2. Comment enregistrer une perte ? Par une sortie motivée.

Une perte génère un mouvement `PERTE` négatif, daté, valorisé au CUMP, avec ingrédient, quantité, auteur et motif (`CASSE`, `PEREMPTION`, `ERREUR_CUISINE`). Une préparation de base renversée avant service est convertie en quantités d’ingrédients selon son rendement. Exemple : perdre un quart de la sauce préparée impute un quart des ingrédients de cette recette de base.

Cela permet de chiffrer le gaspillage séparément des ventes. Annuler une portion ne crée pas de perte si rien n’a été utilisé ; si la portion est jetée avant service, on enregistre la perte une fois. Les écritures validées sont conservées ; une erreur se corrige par une nouvelle écriture justifiée.

## 3. Un menu au choix est-il un plat ? Non : c’est une formule de vente.

Un menu « entrée + plat + dessert » a un prix et trois étapes ; le client choisit exactement un plat autorisé par étape. On enregistre **une ligne facturée**, puis **trois portions en cuisine**. L’entrée peut être servie alors que le dessert est encore en attente. Seuls les plats choisis consomment du stock.

Pour mesurer la marge de chaque plat, le gérant fixe un poids positif par étape. Un menu à 120 MAD HT avec des poids `1:2:1` attribue respectivement 30, 60 et 30 MAD aux portions. Les parts sont tronquées au centime et le reliquat affecté à la dernière étape : leur somme égale exactement le prix vendu. Ces parts servent à l’analyse ; elles ne s’ajoutent pas à la vente du menu.

## 4. Le stock d’un ingrédient peut-il devenir négatif ? Non.

- **En salle**, le disponible est calculé à la demande : stock comptable (somme des mouvements signés) − quantités nécessaires aux portions `EN_ATTENTE`, `EN_PREPARATION` et `PRET`. On décompose aussi leurs bases réutilisables. À la validation, on compare à ce solde le panier entier, choix de menus compris. Si deux portions demandent chacune le dernier œuf, elles ne sont pas acceptées ensemble. Ce calcul ne crée ni mouvement ni enregistrement de réservation.
- **En cuisine**, seul le passage de `PRET` à `SERVI` déclenche la sortie de consommation. Dans une transaction Doctrine, on verrouille la portion et les ingrédients concernés (`LockMode::PESSIMISTIC_WRITE`, ingrédients par identifiant croissant), puis on relit leur stock courant. On contrôle le stock **avant déduction des commandes en cours** : la portion à servir y est déjà comptée parmi les besoins. Si tout est disponible, sorties, coût figé et statut sont enregistrés ensemble. Sinon la portion reste `PRET`, la salle est avertie et rien n’est débité. Confirmer deux fois le même service ne produit qu’une sortie par ingrédient.
- **Concurrence et écarts réels** : l’affichage de disponibilité n’est pas une promesse exclusive entre deux serveurs simultanés. Le verrou au service garantit le stock réel, même après une perte ou un inventaire. Ces opérations verrouillent les mêmes ingrédients. Si le stock corrigé ne couvre plus les commandes, le plat est indisponible en salle et les portions concernées sont à arbitrer en cuisine. Une annulation avant service enlève la portion du calcul des besoins, sans réintégration fictive de stock.

## 5. Que faire si les allergènes sont absents ou incohérents ? Signaler l’incertitude.

La recherche Open Food Facts se fait sur le **code-barres du produit acheté**, pas sur le nom de l’ingrédient. La carte distingue « contient » et « traces possibles ». En l’absence de fiche utilisable, de code-barres ou en cas de contradiction non résolue avec l’étiquette, elle affiche **« information à confirmer »** en plus des mentions connues. Une liste vide n’est jamais une certification « sans allergènes ».

Le gérant peut lever l’incertitude en vérifiant l’étiquette ou la fiche fournisseur ; source, date et validateur sont conservés. Une synchronisation ne remplace pas silencieusement cette vérification. Sans suivi par lot, la carte cumule prudemment les mentions des références susceptibles d’être utilisées pour chaque ingrédient, bases comprises ; pour un menu, elle les présente par choix. La salle ne garantit pas la compatibilité avec une allergie tant que l’information en cause reste à confirmer.
