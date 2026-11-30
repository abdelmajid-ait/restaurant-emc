<?php

declare(strict_types=1);

namespace App\Entity;

use App\Domain\Decimal;
use App\Repository\MouvementStockRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: MouvementStockRepository::class), ORM\UniqueConstraint(fields: ['portion', 'ingredient'])]
class MouvementStock
{
    use Identifie;

    #[ORM\ManyToOne, ORM\JoinColumn(nullable: false), Assert\NotNull]
    public ?Ingredient $ingredient = null;

    #[ORM\ManyToOne, ORM\JoinColumn(nullable: false), Assert\NotNull]
    public ?Utilisateur $auteur = null;

    #[ORM\Column(length: 12), Assert\Choice(['RECEPTION', 'SERVICE', 'PERTE', 'AJUSTEMENT'])]
    public string $type;

    #[ORM\Column(type: 'decimal', precision: 18, scale: 6), Assert\Regex(Decimal::SIGNE), Assert\NotEqualTo('0')]
    public string $quantite;

    #[ORM\Column(type: 'decimal', precision: 18, scale: 6), Assert\Regex(Decimal::MATIERE)]
    public string $coutUnitaireHt;

    #[ORM\Column]
    public \DateTimeImmutable $date;

    #[ORM\OneToOne]
    public ?LigneAchat $ligneAchat = null;

    #[ORM\ManyToOne]
    public ?PortionCuisine $portion = null;

    #[ORM\OneToOne]
    public ?LigneInventaire $ligneInventaire = null;

    #[ORM\Column(length: 20, nullable: true), Assert\Choice(['CASSE', 'PEREMPTION', 'ERREUR_CUISINE'])]
    public ?string $motif = null;

    public static function auCump(string $type, Ingredient $ingredient, string $quantite, Utilisateur $auteur, \DateTimeImmutable $date): self
    {
        $mouvement = new self();
        $mouvement->type = $type;
        $mouvement->ingredient = $ingredient;
        $mouvement->quantite = $quantite;
        $mouvement->coutUnitaireHt = $ingredient->cump;
        $mouvement->auteur = $auteur;
        $mouvement->date = $date;

        return $mouvement;
    }

    #[Assert\IsTrue(message: 'Origine, signe ou motif incompatible avec le type de mouvement.')]
    public function isOrigineValide(): bool
    {
        $origines = array_filter([$this->ligneAchat, $this->portion, $this->ligneInventaire, $this->motif]);
        if (count($origines) !== 1) {
            return false;
        }

        return match ($this->type) {
            'RECEPTION' => $this->ligneAchat !== null && bccomp($this->quantite, '0', 6) > 0,
            'SERVICE' => $this->portion !== null && bccomp($this->quantite, '0', 6) < 0,
            'PERTE' => $this->motif !== null && bccomp($this->quantite, '0', 6) < 0,
            'AJUSTEMENT' => $this->ligneInventaire !== null && bccomp($this->quantite, '0', 6) !== 0,
            default => false,
        };
    }
}
