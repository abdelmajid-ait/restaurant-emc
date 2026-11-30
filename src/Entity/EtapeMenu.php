<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity, ORM\UniqueConstraint(fields: ['menu', 'position'])]
class EtapeMenu
{
    use Identifie, Nomme;

    #[ORM\ManyToOne(inversedBy: 'etapes'), ORM\JoinColumn(nullable: false)]
    public ?Menu $menu = null;

    #[ORM\Column, Assert\Positive]
    public int $position = 1;

    #[ORM\Column, Assert\Positive]
    public int $poids = 1;

    /** @var Collection<int, OptionMenu> */
    #[ORM\OneToMany(mappedBy: 'etape', targetEntity: OptionMenu::class, cascade: ['persist'], orphanRemoval: true)]
    #[Assert\Count(min: 1, minMessage: 'Choisir au moins un plat.'), Assert\Valid]
    private Collection $options;

    public function __construct()
    {
        $this->options = new ArrayCollection();
    }

    public function getOptions(): Collection
    {
        return $this->options;
    }

    /** @return list<Recette> */
    public function getPlats(): array
    {
        return array_values($this->options->map(static fn (OptionMenu $o): Recette => $o->plat)->toArray());
    }

    /** @param iterable<Recette> $plats */
    public function setPlats(iterable $plats): void
    {
        $anciens = $this->options->toArray();
        foreach ($plats as $plat) {
            foreach ($anciens as $cle => $option) {
                if ($option->plat === $plat) {
                    unset($anciens[$cle]);
                    continue 2;
                }
            }
            $option = new OptionMenu();
            $option->etape = $this;
            $option->plat = $plat;
            $this->options->add($option);
        }
        foreach ($anciens as $option) {
            $this->options->removeElement($option);
        }
    }
}
