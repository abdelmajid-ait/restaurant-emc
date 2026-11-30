<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity, UniqueEntity('code')]
class Allergene
{
    use Identifie, Nomme;

    #[ORM\Column(length: 30, unique: true), Assert\NotBlank, Assert\Length(max: 30)]
    public string $code = '';
}
