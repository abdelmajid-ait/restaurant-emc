<?php

declare(strict_types=1);

namespace App\Entity;

use App\Domain\Decimal;
use App\Repository\OffreCarteRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: OffreCarteRepository::class)]
class OffreCarte
{
    use Identifie;

    #[ORM\ManyToOne, ORM\JoinColumn(nullable: false), Assert\NotNull]
    public ?Carte $carte = null;

    #[ORM\ManyToOne]
    public ?Recette $plat = null;

    #[ORM\ManyToOne]
    public ?Menu $menu = null;

    #[ORM\Column(type: 'decimal', precision: 12, scale: 2), Assert\NotBlank, Assert\Regex(Decimal::PRIX)]
    public string $prixHt = '0.00';

    #[Assert\IsTrue(message: 'Choisir soit un plat, soit un menu.')]
    public function isCibleValide(): bool
    {
        return $this->menu ? $this->plat === null : $this->plat?->type === 'PLAT';
    }

    public function __toString(): string
    {
        return (string) ($this->plat ?? $this->menu);
    }

    public function verifierPrix(string $attendu): void
    {
        if (bccomp($this->prixHt, $attendu, 2) !== 0) {
            throw new \DomainException('Le prix de '.$this.' a changé. Retirez cet article et ajoutez-le au nouveau prix.');
        }
    }
}
