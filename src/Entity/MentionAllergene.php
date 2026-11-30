<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity, ORM\UniqueConstraint(fields: ['produit', 'allergene']), UniqueEntity(['produit', 'allergene'])]
class MentionAllergene
{
    use Identifie;

    #[ORM\ManyToOne, ORM\JoinColumn(nullable: false), Assert\NotNull]
    public ?ProduitAchete $produit = null;

    #[ORM\ManyToOne, ORM\JoinColumn(nullable: false), Assert\NotNull]
    public ?Allergene $allergene = null;

    #[ORM\Column(length: 12), Assert\Choice(['CONTIENT', 'TRACE'])]
    public string $mention = 'CONTIENT';
}
