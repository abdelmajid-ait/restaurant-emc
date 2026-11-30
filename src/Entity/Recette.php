<?php

declare(strict_types=1);

namespace App\Entity;

use App\Domain\Decimal;
use App\Repository\RecetteRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

#[ORM\Entity(repositoryClass: RecetteRepository::class)]
class Recette
{
    use Identifie, Nomme;

    public const CATEGORIES = ['ENTREE', 'PRINCIPAL', 'DESSERT'];

    #[ORM\Column(length: 4), Assert\Choice(['PLAT', 'BASE'])]
    public string $type = 'PLAT';

    #[ORM\Column(length: 12, nullable: true), Assert\Choice(self::CATEGORIES)]
    public ?string $categorie = null;

    #[ORM\Column(type: 'decimal', precision: 18, scale: 6)]
    #[Assert\Regex(Decimal::MATIERE), Assert\Positive]
    public string $rendement = '1';

    #[ORM\ManyToOne, ORM\JoinColumn(nullable: false), Assert\NotNull]
    public ?Unite $unite = null;

    /** @var Collection<int, ComposantRecette> */
    #[ORM\OneToMany(mappedBy: 'recette', targetEntity: ComposantRecette::class, cascade: ['persist'], orphanRemoval: true)]
    #[Assert\Count(min: 1, minMessage: 'Ajouter au moins un composant.'), Assert\Valid]
    private Collection $composants;

    public function __construct()
    {
        $this->composants = new ArrayCollection();
    }

    public function getComposants(): Collection
    {
        return $this->composants;
    }

    public function addComposant(ComposantRecette $composant): void
    {
        $composant->recette = $this;
        if (!$this->composants->contains($composant)) {
            $this->composants->add($composant);
        }
    }

    public function removeComposant(ComposantRecette $composant): void
    {
        $this->composants->removeElement($composant);
    }

    public function utilise(self $cible, array $visites = []): bool
    {
        if ($this === $cible) {
            return true;
        }
        $id = spl_object_id($this);
        if (isset($visites[$id])) {
            return false;
        }
        $visites[$id] = true;
        foreach ($this->composants as $composant) {
            if ($composant->base?->utilise($cible, $visites)) {
                return true;
            }
        }

        return false;
    }

    #[Assert\Callback]
    public function verifierType(ExecutionContextInterface $context): void
    {
        if ($this->type === 'PLAT' && $this->categorie === null) {
            $context->buildViolation('Choisir une catégorie pour le plat.')->atPath('categorie')->addViolation();
        }
        if ($this->unite && ($this->type === 'PLAT') !== ($this->unite->dimension === 'PORTION')) {
            $context->buildViolation('Un plat produit des portions ; une base produit une quantité de matière.')->atPath('unite')->addViolation();
        }
    }

    /** @return array<int, array{ingredient: Ingredient, quantite: string}> Quantités dans les unités du stock. */
    public function besoins(string $production = '1', array $chemin = []): array
    {
        $id = spl_object_id($this);
        if (isset($chemin[$id])) {
            throw new \DomainException('Cycle entre préparations.');
        }
        $chemin[$id] = true;
        $besoins = [];
        foreach ($this->composants as $composant) {
            $quantite = bcdiv(bcmul($composant->quantite, $production, 12), $this->rendement, 12);
            if ($composant->ingredient !== null) {
                $ingredient = $composant->ingredient;
                $lignes = [['ingredient' => $ingredient, 'quantite' => $composant->unite->convertir($quantite, $ingredient->uniteStock)]];
            } else {
                $base = $composant->base;
                $lignes = $base->besoins($composant->unite->convertir($quantite, $base->unite), $chemin);
            }
            foreach ($lignes as $ligne) {
                $cle = spl_object_id($ligne['ingredient']);
                $total = bcadd($besoins[$cle]['quantite'] ?? '0', $ligne['quantite'], 6);
                $besoins[$cle] = ['ingredient' => $ligne['ingredient'], 'quantite' => $total];
            }
        }

        return $besoins;
    }
}
