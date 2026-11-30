<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
class Carte
{
    use Identifie, Nomme;

    #[ORM\Column(type: 'date_immutable'), Assert\NotNull]
    public \DateTimeImmutable $debut;

    #[ORM\Column(type: 'date_immutable', nullable: true), Assert\GreaterThanOrEqual(propertyPath: 'debut')]
    public ?\DateTimeImmutable $fin = null;

    public function __construct()
    {
        $this->debut = new \DateTimeImmutable('today');
    }
}
