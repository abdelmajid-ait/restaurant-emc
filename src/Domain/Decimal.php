<?php

declare(strict_types=1);

namespace App\Domain;

final class Decimal
{
    // DECIMAL(18,6) pour les matières, DECIMAL(12,2) pour les prix facturés.
    public const MATIERE = '/^\d{1,12}(?:\.\d{1,6})?$/D';
    public const SIGNE = '/^-?\d{1,12}(?:\.\d{1,6})?$/D';
    public const PRIX = '/^\d{1,10}(?:\.\d{1,2})?$/D';

    public static function verifierQuantite(string $quantite, bool $zeroPermis = false): void
    {
        if (!preg_match(self::MATIERE, $quantite) || (!$zeroPermis && bccomp($quantite, '0', 6) === 0)) {
            throw new \DomainException('Quantité invalide : utiliser un décimal '.($zeroPermis ? 'positif ou nul' : 'strictement positif').' à six décimales maximum.');
        }
    }
}
