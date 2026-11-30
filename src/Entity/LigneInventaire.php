<?php

declare(strict_types=1);

namespace App\Entity;

use App\Domain\Decimal;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity, ORM\UniqueConstraint(fields: ['inventaire', 'ingredient'])]
class LigneInventaire
{
    use Identifie;

    #[ORM\ManyToOne, ORM\JoinColumn(nullable: false), Assert\NotNull]
    public ?Inventaire $inventaire = null;

    #[ORM\ManyToOne, ORM\JoinColumn(nullable: false), Assert\NotNull]
    public ?Ingredient $ingredient = null;

    #[ORM\Column(type: 'decimal', precision: 18, scale: 6), Assert\NotBlank, Assert\Regex(Decimal::MATIERE)]
    public string $theorique = '0';

    #[ORM\Column(type: 'decimal', precision: 18, scale: 6, nullable: true), Assert\Regex(Decimal::MATIERE)]
    public ?string $comptee = null;

    // 0 = journal encore vide ; null = brouillon antérieur au suivi des mouvements.
    #[ORM\Column(nullable: true)]
    public ?int $dernierMouvementId = null;

    public function ecart(): ?string
    {
        return $this->comptee === null ? null : bcsub($this->comptee, $this->theorique, 6);
    }
}
