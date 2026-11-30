<?php

declare(strict_types=1);

namespace App\Admin;

use App\Entity\{Achat, Allergene, Carte, Fournisseur, Ingredient, Menu, OffreCarte, ProduitAchete, Recette, TableSalle, Utilisateur};

enum Rubrique: string
{
    case Ingredients = 'ingredients';
    case Produits = 'produits';
    case Allergenes = 'allergenes';
    case Fournisseurs = 'fournisseurs';
    case Achats = 'receptions';
    case Bases = 'bases';
    case Plats = 'plats';
    case Menus = 'menus';
    case Cartes = 'cartes';
    case Offres = 'tarifs';
    case Tables = 'tables';
    case Utilisateurs = 'utilisateurs';

    public function titre(): string
    {
        return match ($this) {
            self::Ingredients => 'Ingrédients', self::Produits => 'Produits achetés', self::Fournisseurs => 'Fournisseurs',
            self::Allergenes => 'Référentiel des allergènes',
            self::Achats => 'Réceptions d’achats', self::Bases => 'Préparations de base', self::Plats => 'Plats',
            self::Menus => 'Menus composés', self::Cartes => 'Cartes de saison', self::Offres => 'Tarifs de la carte',
            self::Tables => 'Tables de salle', self::Utilisateurs => 'Utilisateurs',
        };
    }

    public function classe(): string
    {
        return match ($this) {
            self::Ingredients => Ingredient::class, self::Produits => ProduitAchete::class, self::Fournisseurs => Fournisseur::class,
            self::Allergenes => Allergene::class,
            self::Achats => Achat::class, self::Bases, self::Plats => Recette::class, self::Menus => Menu::class,
            self::Cartes => Carte::class, self::Offres => OffreCarte::class, self::Tables => TableSalle::class,
            self::Utilisateurs => Utilisateur::class,
        };
    }

    public function colonnes(): array
    {
        return match ($this) {
            self::Ingredients => ['nom' => 'Ingrédient', 'stock' => 'En stock', 'uniteStock' => 'Unité', 'seuil' => 'Seuil', 'cump' => 'CUMP (MAD/unité)'],
            self::Produits => ['nom' => 'Référence', 'ingredient' => 'Ingrédient', 'contenu' => 'Contenu du colis', 'ean' => 'EAN', 'utilisable' => 'En cuisine', 'etatAllergenes' => 'Allergènes'],
            self::Allergenes => ['nom' => 'Allergène', 'code' => 'Code'],
            self::Fournisseurs => ['nom' => 'Raison sociale', 'contact' => 'Contact'],
            self::Achats => ['reference' => 'Bon de livraison', 'dateReception' => 'Réception', 'fournisseur' => 'Fournisseur', 'etat' => 'État'],
            self::Bases, self::Plats => ['nom' => 'Recette', 'categorie' => 'Catégorie', 'rendement' => 'Rendement', 'unite' => 'Unité'],
            self::Menus => ['nom' => 'Formule', 'etapes' => 'Étapes'],
            self::Cartes => ['nom' => 'Carte', 'debut' => 'Début', 'fin' => 'Fin'],
            self::Offres => ['carte' => 'Carte', 'plat' => 'Plat', 'menu' => 'Menu', 'prixHt' => 'Prix HT (MAD)'],
            self::Tables => ['numero' => 'Table nº', 'capacite' => 'Places'],
            self::Utilisateurs => ['identifiant' => 'Identifiant', 'role' => 'Rôle'],
        };
    }
}
