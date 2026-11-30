<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Domain\ConversionUnites;
use App\Entity\Unite;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ConversionUnitesTest extends TestCase
{
    public static function conversions(): iterable
    {
        yield 'kg → g' => ['0.000125', 'kg', 'g', '0.125000'];
        yield 'g → kg' => ['125.5', 'g', 'kg', '0.125500'];
        yield 'millionème de gramme → kg' => ['0.000001', 'g', 'kg', '0.000000001'];
        yield 'retour sans perte' => ['0.000000001', 'kg', 'g', '0.000001'];
        yield 'L → mL' => ['1.000001', 'L', 'mL', '1000.001000'];
        yield 'mL → L' => ['12.345', 'mL', 'L', '0.012345'];
        yield 'pièces fractionnaires' => ['0.25', 'pièce', 'pièce', '0.250000'];
        yield 'zéro' => ['0', 'kg', 'g', '0.000000'];
        yield 'précision au-delà du float' => ['999999999999.000001', 'g', 'g', '999999999999.000001'];
    }

    #[DataProvider('conversions')]
    public function testConvertitSansFlottant(string $quantite, string $source, string $cible, string $attendu): void
    {
        self::assertSame($attendu, (new ConversionUnites())->convertir($quantite, $source, $cible));
    }

    public static function incompatibles(): iterable
    {
        yield ['1', 'kg', 'mL'];
        yield ['1', 'pièce', 'g'];
        yield ['1', 'portion', 'pièce'];
        yield ['1', 'tasse', 'tasse'];
        yield ['1', 'L', 'inconnue'];
        yield ['1e3', 'g', 'g'];
    }

    #[DataProvider('incompatibles')]
    public function testRefuseUneConversionInvalide(string $quantite, string $source, string $cible): void
    {
        $this->expectException(\DomainException::class);
        (new ConversionUnites())->convertir($quantite, $source, $cible);
    }

    public function testUnFacteurIncoherentNeModifiePasLeStock(): void
    {
        $kg = new Unite();
        $kg->symbole = 'kg';
        $kg->facteur = '0';
        $this->expectException(\DomainException::class);
        (new ConversionUnites())->convertir('1', $kg, 'g');
    }
}
