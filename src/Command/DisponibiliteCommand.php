<?php

declare(strict_types=1);

namespace App\Command;

use App\Domain\DisponibiliteStock;
use App\Entity\OffreCarte;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:stock:disponibilite', description: 'Afficher le disponible des offres et les identifiants des choix de menu.')]
final readonly class DisponibiliteCommand
{
    public function __construct(private EntityManagerInterface $em, private DisponibiliteStock $stock)
    {
    }

    public function __invoke(SymfonyStyle $io): int
    {
        $disponibles = $this->stock->disponibles();
        $lignes = [];
        foreach ($this->em->getRepository(OffreCarte::class)->findBy([], ['id' => 'ASC']) as $offre) {
            $dispo = $offre->plat ? $this->stock->platDisponible($offre->plat, $disponibles) : $this->stock->menuDisponible($offre->menu, $disponibles);
            $choix = [];
            foreach ($offre->menu?->getEtapes() ?? [] as $etape) {
                $options = [];
                foreach ($etape->getOptions() as $option) {
                    $options[] = $option->getId().' '.$option->plat->nom;
                }
                $choix[] = $etape->nom.' : '.implode(', ', $options);
            }
            $lignes[] = [$offre->getId(), (string) $offre, $dispo ? 'Disponible' : 'Indisponible', implode("\n", $choix)];
        }
        $io->table(['Offre', 'Article', 'Stock', 'Options par étape'], $lignes);
        foreach ($this->stock->portionsAArbitrer($disponibles) as $id => $manques) {
            $io->warning('Portion '.$id.' à arbitrer : '.implode(', ', $manques));
        }

        return 0;
    }
}
