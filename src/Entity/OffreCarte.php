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

    /** @return array{plat: ?int, menu: ?int, prixHt: string} Ce que le serveur a mis au panier. */
    public function conditionsVente(): array
    {
        return ['plat' => $this->plat?->getId(), 'menu' => $this->menu?->getId(), 'prixHt' => $this->prixHt];
    }

    /** @param array{plat: ?int, menu: ?int, prixHt: string} $attendu */
    public function verifierVente(array $attendu): void
    {
        if ($this->plat?->getId() !== $attendu['plat'] || $this->menu?->getId() !== $attendu['menu']) {
            throw new \DomainException('L’article proposé a changé. Retirez-le du panier et choisissez sur la carte à jour.');
        }
        if (bccomp($this->prixHt, $attendu['prixHt'], 2) !== 0) {
            throw new \DomainException('Le prix de '.$this.' a changé. Retirez cet article et ajoutez-le au nouveau prix.');
        }
    }
}
