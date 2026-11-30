<?php

declare(strict_types=1);

namespace App\Entity;

use App\Domain\Decimal;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
class LigneCommande
{
    use Identifie;

    #[ORM\ManyToOne, ORM\JoinColumn(nullable: false), Assert\NotNull]
    public Commande $commande;

    #[ORM\ManyToOne, ORM\JoinColumn(nullable: false), Assert\NotNull]
    public OffreCarte $offre;

    #[ORM\Column(length: 120), Assert\NotBlank]
    public string $libelleVendu;

    #[ORM\Column(type: 'decimal', precision: 12, scale: 2), Assert\Regex(Decimal::PRIX)]
    public string $prixVenduHt;

    public function __construct(Commande $commande, OffreCarte $offre)
    {
        $this->commande = $commande;
        $this->offre = $offre;
        $this->libelleVendu = (string) $offre;
        $this->prixVenduHt = $offre->prixHt;
    }
}
