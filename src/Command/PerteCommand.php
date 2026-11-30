<?php

declare(strict_types=1);

namespace App\Command;

use App\Domain\EnregistrementPerte;
use App\Entity\{Ingredient, Recette, Utilisateur};
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\{Argument, AsCommand};
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:stock:perte', description: 'Enregistrer une perte d’ingrédient ou de base au CUMP courant.')]
final readonly class PerteCommand
{
    public function __construct(private EntityManagerInterface $em, private EnregistrementPerte $pertes)
    {
    }

    public function __invoke(
        #[Argument('ingredient ou base')] string $type, #[Argument] int $id, #[Argument] string $quantite,
        #[Argument] string $unite, #[Argument] string $motif, #[Argument('Identifiant du compte')] string $auteur, SymfonyStyle $io,
    ): int {
        $classe = match ($type) {
            'ingredient' => Ingredient::class, 'base' => Recette::class,
            default => throw new \DomainException('Préciser ingredient ou base.'),
        };
        $matiere = $this->em->find($classe, $id) ?? throw new \DomainException('Matière inconnue.');
        $compte = $this->em->getRepository(Utilisateur::class)->findOneBy(['identifiant' => $auteur]) ?? throw new \DomainException('Compte inconnu.');
        $this->pertes->enregistrer($matiere, $quantite, $unite, $motif, $compte);
        $io->success('Perte enregistrée. app:stock:disponibilite indique les portions à arbitrer.');

        return 0;
    }
}
