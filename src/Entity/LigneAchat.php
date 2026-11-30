<?php

declare(strict_types=1);

namespace App\Entity;

use App\Domain\Decimal;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
class LigneAchat
{
    use Identifie;

    #[ORM\ManyToOne(inversedBy: 'lignes'), ORM\JoinColumn(nullable: false)]
    public ?Achat $achat = null;

    #[ORM\ManyToOne, ORM\JoinColumn(nullable: false), Assert\NotNull]
    public ?ProduitAchete $produit = null;

    #[ORM\Column(type: 'decimal', precision: 18, scale: 6), Assert\Regex(Decimal::MATIERE), Assert\Positive]
    public string $quantiteLivree = '1';

    #[ORM\Column(type: 'decimal', precision: 12, scale: 2), Assert\NotBlank, Assert\Regex(Decimal::PRIX)]
    public string $montantHt = '0.00';

    #[ORM\Column(type: 'decimal', precision: 18, scale: 6, nullable: true)]
    public ?string $quantiteStock = null;
}
