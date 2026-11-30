<?php

declare(strict_types=1);

namespace App\Entity;

use App\Domain\Decimal;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

#[ORM\Entity, ORM\HasLifecycleCallbacks]
class ComposantRecette
{
    use Identifie;

    #[ORM\ManyToOne(inversedBy: 'composants'), ORM\JoinColumn(nullable: false)]
    public ?Recette $recette = null;

    #[ORM\ManyToOne]
    public ?Ingredient $ingredient = null;

    #[ORM\ManyToOne]
    public ?Recette $base = null;

    #[ORM\ManyToOne, ORM\JoinColumn(nullable: false), Assert\NotNull]
    public ?Unite $unite = null;

    #[ORM\Column(type: 'decimal', precision: 18, scale: 6)]
    #[Assert\Regex(Decimal::MATIERE), Assert\Positive]
    public string $quantite = '1';

    private function erreur(): ?string
    {
        if (($this->ingredient === null) === ($this->base === null)) {
            return 'Choisir soit un ingrédient, soit une préparation de base.';
        }
        if ($this->base && ($this->base->type !== 'BASE' || ($this->recette && $this->base->utilise($this->recette)))) {
            return 'La cible doit être une base et ne peut pas former de cycle avec cette recette.';
        }
        $cible = $this->ingredient?->uniteStock ?? $this->base?->unite;
        if ($cible && $this->unite && $this->unite->dimension !== $cible->dimension) {
            return 'L’unité du composant est incompatible avec celle de la matière choisie.';
        }

        return null;
    }

    #[Assert\Callback]
    public function valider(ExecutionContextInterface $context): void
    {
        if ($erreur = $this->erreur()) {
            $context->buildViolation($erreur)->addViolation();
        }
    }

    #[ORM\PrePersist, ORM\PreUpdate]
    public function verifierComposition(): void
    {
        if ($erreur = $this->erreur()) {
            throw new \DomainException($erreur);
        }
    }
}
