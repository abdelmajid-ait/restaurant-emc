<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
class Inventaire
{
    use Identifie;

    #[ORM\ManyToOne, ORM\JoinColumn(nullable: false), Assert\NotNull]
    public ?Utilisateur $responsable = null;

    #[ORM\Column]
    public \DateTimeImmutable $compteLe;

    #[ORM\Column(length: 12), Assert\Choice(['BROUILLON', 'VALIDE'])]
    public string $etat = 'BROUILLON';

    public function __construct()
    {
        $this->compteLe = new \DateTimeImmutable();
    }
}
