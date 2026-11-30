<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity, ORM\UniqueConstraint(fields: ['fournisseur', 'reference']), UniqueEntity(['fournisseur', 'reference'])]
class Achat
{
    use Identifie;

    #[ORM\ManyToOne, ORM\JoinColumn(nullable: false), Assert\NotNull]
    public ?Fournisseur $fournisseur = null;

    #[ORM\Column(length: 80), Assert\NotBlank, Assert\Length(max: 80)]
    public string $reference = '';

    #[ORM\Column, Assert\NotNull]
    public \DateTimeImmutable $dateReception;

    #[ORM\Column(length: 12), Assert\Choice(['BROUILLON', 'VALIDE'])]
    public string $etat = 'BROUILLON';

    /** @var Collection<int, LigneAchat> */
    #[ORM\OneToMany(mappedBy: 'achat', targetEntity: LigneAchat::class, cascade: ['persist'], orphanRemoval: true)]
    #[Assert\Count(min: 1, minMessage: 'Ajouter au moins une ligne de livraison.'), Assert\Valid]
    private Collection $lignes;

    public function __construct()
    {
        $this->dateReception = new \DateTimeImmutable();
        $this->lignes = new ArrayCollection();
    }

    public function getLignes(): Collection
    {
        return $this->lignes;
    }

    public function addLigne(LigneAchat $ligne): void
    {
        $ligne->achat = $this;
        if (!$this->lignes->contains($ligne)) {
            $this->lignes->add($ligne);
        }
    }

    public function removeLigne(LigneAchat $ligne): void
    {
        $this->lignes->removeElement($ligne);
    }

    public function __toString(): string
    {
        return $this->reference;
    }
}
