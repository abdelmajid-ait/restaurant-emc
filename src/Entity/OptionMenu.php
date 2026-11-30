<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity, ORM\UniqueConstraint(fields: ['etape', 'plat'])]
class OptionMenu
{
    use Identifie;

    #[ORM\ManyToOne(inversedBy: 'options'), ORM\JoinColumn(nullable: false)]
    public ?EtapeMenu $etape = null;

    #[ORM\ManyToOne, ORM\JoinColumn(nullable: false), Assert\NotNull]
    public ?Recette $plat = null;

    #[Assert\IsTrue(message: 'Une option doit désigner un plat.')]
    public function isPlatValide(): bool
    {
        return $this->plat === null || $this->plat->type === 'PLAT';
    }
}
