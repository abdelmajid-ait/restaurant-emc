<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
class Menu
{
    use Identifie, Nomme;

    /** @var Collection<int, EtapeMenu> */
    #[ORM\OneToMany(mappedBy: 'menu', targetEntity: EtapeMenu::class, cascade: ['persist'], orphanRemoval: true)]
    #[ORM\OrderBy(['position' => 'ASC']), Assert\Count(min: 1), Assert\Valid]
    private Collection $etapes;

    public function __construct()
    {
        $this->etapes = new ArrayCollection();
    }

    public function getEtapes(): Collection
    {
        return $this->etapes;
    }

    public function addEtape(EtapeMenu $etape): void
    {
        $etape->menu = $this;
        if (!$this->etapes->contains($etape)) {
            $this->etapes->add($etape);
        }
    }

    public function removeEtape(EtapeMenu $etape): void
    {
        $this->etapes->removeElement($etape);
    }

    #[Assert\IsTrue(message: 'Les positions des étapes doivent être distinctes.')]
    public function isOrdreUnique(): bool
    {
        $positions = $this->etapes->map(static fn (EtapeMenu $e): int => $e->position)->toArray();

        return count($positions) === count(array_unique($positions));
    }

    /** @param list<OptionMenu> $choix @return list<OptionMenu> */
    public function ordonnerChoix(array $choix): array
    {
        $parPosition = [];
        foreach ($choix as $option) {
            $etape = $option->etape;
            if (!$this->etapes->contains($etape) || !$etape->getOptions()->contains($option) || isset($parPosition[$etape->position])) {
                throw new \DomainException('Choisir exactement un plat autorisé par étape.');
            }
            $parPosition[$etape->position] = $option;
        }
        if ($parPosition === [] || count($parPosition) !== $this->etapes->count()) {
            throw new \DomainException('Choisir exactement un plat autorisé par étape.');
        }
        ksort($parPosition, SORT_NUMERIC);

        return array_values($parPosition);
    }

    /** @return array<int, string> Montant HT par position ; le reliquat revient à la dernière étape. */
    public function repartirPrix(string $prix): array
    {
        $etapes = $this->etapes->toArray();
        usort($etapes, static fn (EtapeMenu $a, EtapeMenu $b): int => $a->position <=> $b->position);
        $poids = array_sum(array_column($etapes, 'poids'));
        $reste = $prix;
        $parts = [];
        foreach ($etapes as $index => $etape) {
            $part = $index === array_key_last($etapes) ? $reste : bcdiv(bcmul($prix, (string) $etape->poids, 2), (string) $poids, 2);
            $parts[$etape->position] = $part;
            $reste = bcsub($reste, $part, 2);
        }

        return $parts;
    }
}
