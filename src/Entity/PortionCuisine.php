<?php

declare(strict_types=1);

namespace App\Entity;

use App\Domain\Decimal;
use App\Repository\PortionCuisineRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: PortionCuisineRepository::class), ORM\Index(fields: ['statut'])]
class PortionCuisine
{
    use Identifie;

    public const EN_COURS = ['EN_ATTENTE', 'EN_PREPARATION', 'PRET'];

    #[ORM\ManyToOne, ORM\JoinColumn(nullable: false), Assert\NotNull]
    public LigneCommande $ligne;

    #[ORM\ManyToOne, ORM\JoinColumn(nullable: false), Assert\NotNull]
    public Recette $plat;

    #[ORM\ManyToOne]
    public ?OptionMenu $optionMenu;

    #[ORM\Column(length: 120), Assert\NotBlank]
    public string $libellePlat;

    #[ORM\Column(type: 'decimal', precision: 12, scale: 2), Assert\Regex(Decimal::PRIX)]
    public string $partPrixHt;

    #[ORM\Column(type: 'decimal', precision: 18, scale: 6, nullable: true), Assert\Regex(Decimal::MATIERE)]
    public ?string $coutMatiereHt = null;

    #[ORM\Column(length: 16), Assert\Choice(['EN_ATTENTE', 'EN_PREPARATION', 'PRET', 'SERVI', 'ANNULE'])]
    public string $statut = 'EN_ATTENTE';

    #[ORM\Column]
    public \DateTimeImmutable $envoyeeLe;

    #[ORM\Column(nullable: true)]
    public ?\DateTimeImmutable $commenceeLe = null;

    #[ORM\Column(nullable: true)]
    public ?\DateTimeImmutable $preteLe = null;

    #[ORM\Column(nullable: true)]
    public ?\DateTimeImmutable $servieLe = null;

    public function getLibelleStatut(): string
    {
        return match ($this->statut) {
            'EN_ATTENTE' => 'En attente', 'EN_PREPARATION' => 'En préparation',
            'PRET' => 'Prête', 'SERVI' => 'Servie', 'ANNULE' => 'Annulée',
            default => $this->statut,
        };
    }

    public function __construct(LigneCommande $ligne, ?OptionMenu $option = null)
    {
        $this->ligne = $ligne;
        $this->optionMenu = $option;
        if ($option !== null && $ligne->offre->menu !== null && $option->etape->menu === $ligne->offre->menu) {
            $this->plat = $option->plat;
            $this->partPrixHt = $ligne->offre->menu->repartirPrix($ligne->prixVenduHt)[$option->etape->position];
        } elseif ($option === null && $ligne->offre->plat !== null) {
            $this->plat = $ligne->offre->plat;
            $this->partPrixHt = $ligne->prixVenduHt;
        } else {
            throw new \DomainException('Choix incompatible avec la ligne vendue.');
        }
        $this->libellePlat = $this->plat->nom;
        $this->envoyeeLe = new \DateTimeImmutable();
    }
}
