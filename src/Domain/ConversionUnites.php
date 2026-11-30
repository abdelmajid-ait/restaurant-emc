<?php

declare(strict_types=1);

namespace App\Domain;

use App\Entity\Unite;

final class ConversionUnites
{
    private const UNITES = [
        'g' => ['MASSE', '1'], 'kg' => ['MASSE', '1000'],
        'mL' => ['VOLUME', '1'], 'L' => ['VOLUME', '1000'],
        'pièce' => ['NOMBRE', '1'], 'portion' => ['PORTION', '1'],
    ];

    public function convertir(string $quantite, Unite|string $source, Unite|string $cible, ?int $decimales = null): string
    {
        [$dimensionSource, $facteurSource] = $this->definition($source);
        [$dimensionCible, $facteurCible] = $this->definition($cible);
        if ($dimensionSource !== $dimensionCible) {
            throw new \DomainException('Conversion entre dimensions incompatibles.');
        }
        if (!preg_match('/^-?\d+(?:\.\d+)?$/D', $quantite)) {
            throw new \DomainException('La quantité doit être un nombre décimal.');
        }
        // Les facteurs sont des puissances de dix : la conversion inverse reste exacte,
        // même pour 0.000001 g = 0.000000001 kg. Seul l'appelant peut imposer un arrondi.
        $fraction = explode('.', $quantite, 2)[1] ?? '';
        $decimales ??= max(6, strlen(rtrim($fraction, '0')) + strlen($facteurCible) - strlen($facteurSource));

        return bcdiv(bcmul($quantite, $facteurSource, $decimales), $facteurCible, $decimales);
    }

    private function definition(Unite|string $unite): array
    {
        $symbole = $unite instanceof Unite ? $unite->symbole : $unite;
        $definition = self::UNITES[$symbole] ?? throw new \DomainException('Unité inconnue : '.$symbole.'.');
        if ($unite instanceof Unite && ($unite->dimension !== $definition[0]
            || !preg_match(Decimal::MATIERE, $unite->facteur) || bccomp($unite->facteur, $definition[1], 6) !== 0)) {
            throw new \DomainException('Définition incohérente de l’unité '.$symbole.'.');
        }

        return $definition;
    }
}
