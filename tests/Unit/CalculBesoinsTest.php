<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Domain\CalculBesoins;
use App\Entity\{ComposantRecette, Ingredient, Recette, Unite};
use PHPUnit\Framework\TestCase;

final class CalculBesoinsTest extends TestCase
{
    public function testRendementsImbriquesEtArrondiApresSommeDesChemins(): void
    {
        $g = new Unite();
        $g->symbole = 'g';
        $farine = new Ingredient();
        $farine->uniteStock = $g;
        $fond = new Recette();
        $fond->type = 'BASE';
        $fond->unite = $g;
        $fond->rendement = '3';
        $this->composer($fond, $farine, '1', $g);
        $sauce = new Recette();
        $sauce->type = 'BASE';
        $sauce->unite = $g;
        $sauce->rendement = '2';
        $this->composer($sauce, $fond, '1', $g);
        $plat = new Recette();
        $plat->unite = new Unite();
        $plat->unite->symbole = 'portion';
        $plat->unite->dimension = 'PORTION';
        $plat->rendement = '2';
        $this->composer($plat, $sauce, '2', $g);
        $this->composer($plat, $fond, '2', $g);
        $this->composer($plat, $farine, '1', $g);
        // Par portion : 1/6 + 1/3 + 1/2 = 1 g. Pas d'arrondi par branche.
        self::assertSame('1.000000', array_values($plat->besoins())[0]['quantite']);
        self::assertSame('0.166667', array_values((new CalculBesoins())->recette($sauce))[0]['quantite']);
    }

    public function testUnCycleEstRefuseAuCalcul(): void
    {
        $base = new Recette();
        $base->type = 'BASE';
        $base->unite = new Unite();
        $base->unite->symbole = 'g';
        $this->composer($base, $base, '1', $base->unite);
        $this->expectExceptionMessage('Cycle');
        $base->besoins();
    }

    private function composer(Recette $recette, Ingredient|Recette $cible, string $quantite, Unite $unite): void
    {
        $composant = new ComposantRecette();
        if ($cible instanceof Ingredient) {
            $composant->ingredient = $cible;
        } else {
            $composant->base = $cible;
        }
        $composant->quantite = $quantite;
        $composant->unite = $unite;
        $recette->addComposant($composant);
    }
}
