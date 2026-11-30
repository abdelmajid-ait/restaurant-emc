<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity, UniqueEntity('numero')]
class TableSalle
{
    use Identifie;

    #[ORM\Column(unique: true), Assert\Positive]
    public int $numero = 1;

    #[ORM\Column, Assert\Range(min: 1, max: 60)]
    public int $capacite = 4;

    public function __toString(): string
    {
        return 'Table '.$this->numero;
    }
}
