<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
class Commande
{
    use Identifie;

    #[ORM\ManyToOne, ORM\JoinColumn(nullable: false), Assert\NotNull]
    public ?TableSalle $tableSalle = null;

    #[ORM\ManyToOne, ORM\JoinColumn(nullable: false), Assert\NotNull]
    public ?Utilisateur $serveur = null;

    #[ORM\Column, Assert\Positive]
    public int $couverts = 1;

    #[ORM\Column]
    public \DateTimeImmutable $ouverteLe;

    #[ORM\Column(nullable: true)]
    public ?\DateTimeImmutable $clotureeLe = null;

    #[ORM\Column(length: 12), Assert\Choice(choices: ['OUVERTE', 'CLOTUREE', 'ANNULEE'])]
    public string $etat = 'OUVERTE';

    public function __construct()
    {
        $this->ouverteLe = new \DateTimeImmutable();
    }

    #[Assert\IsTrue(message: 'Le nombre de convives dépasse la capacité de la table.')]
    public function isCapaciteSuffisante(): bool
    {
        return !$this->tableSalle || $this->couverts <= $this->tableSalle->capacite;
    }
}
