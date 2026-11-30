<?php

declare(strict_types=1);

namespace App\Command;

use App\Domain\ServiceCuisine;
use App\Entity\{PortionCuisine, Utilisateur};
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\{Argument, AsCommand};
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:cuisine:portion', description: 'Changer le statut d’une portion ; SERVI enregistre sa consommation.')]
final readonly class PortionCommand
{
    public function __construct(private EntityManagerInterface $em, private ServiceCuisine $cuisine)
    {
    }

    public function __invoke(#[Argument] int $portion, #[Argument] string $statut, #[Argument('Identifiant du compte')] string $auteur, SymfonyStyle $io): int
    {
        $plat = $this->em->find(PortionCuisine::class, $portion) ?? throw new \DomainException('Portion inconnue.');
        $compte = $this->em->getRepository(Utilisateur::class)->findOneBy(['identifiant' => $auteur]) ?? throw new \DomainException('Compte inconnu.');
        $this->cuisine->passer($plat, $statut, $compte);
        $io->success($plat->libellePlat.' : '.$plat->statut);

        return 0;
    }
}
