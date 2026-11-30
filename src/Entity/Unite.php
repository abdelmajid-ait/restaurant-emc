<?php

declare(strict_types=1);

namespace App\Entity;

use App\Domain\Decimal;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity, UniqueEntity('symbole')]
class Unite
{
    use Identifie;

    #[ORM\Column(length: 12, unique: true)]
    #[Assert\NotBlank, Assert\Length(max: 12)]
    public string $symbole = '';

    #[ORM\Column(length: 12)]
    #[Assert\Choice(['MASSE', 'VOLUME', 'NOMBRE', 'PORTION'])]
    public string $dimension = 'MASSE';

    #[ORM\Column(type: 'decimal', precision: 18, scale: 6)]
    #[Assert\Regex(Decimal::MATIERE), Assert\Positive]
    public string $facteur = '1';

    public function convertir(string $quantite, self $cible): string
    {
        if ($this->dimension !== $cible->dimension) {
            throw new \DomainException('Conversion entre dimensions incompatibles.');
        }

        return bcdiv(bcmul($quantite, $this->facteur, 12), $cible->facteur, 6);
    }

    public function __toString(): string
    {
        return $this->symbole;
    }
}
