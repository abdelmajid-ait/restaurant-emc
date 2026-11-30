<?php

declare(strict_types=1);

namespace App\Entity;

use App\Domain\Decimal;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
class Ingredient
{
    use Identifie, Nomme;

    #[ORM\ManyToOne, ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull]
    public ?Unite $uniteStock = null;

    #[ORM\Column(type: 'decimal', precision: 18, scale: 6)]
    #[Assert\NotBlank, Assert\Regex(Decimal::MATIERE)]
    public string $seuil = '0';

    #[ORM\Column(type: 'decimal', precision: 18, scale: 6)]
    #[Assert\NotBlank, Assert\Regex(Decimal::MATIERE)]
    public string $cump = '0';

    #[Assert\IsTrue(message: 'Choisir une unité de stock : g, mL ou pièce.')]
    public function isUniteStockValide(): bool
    {
        return $this->uniteStock === null || in_array($this->uniteStock->symbole, ['g', 'mL', 'pièce'], true);
    }
}
