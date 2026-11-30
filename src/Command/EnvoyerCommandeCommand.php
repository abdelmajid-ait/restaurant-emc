<?php

declare(strict_types=1);

namespace App\Command;

use App\Domain\PriseCommande;
use App\Entity\{Commande, OffreCarte, OptionMenu};
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\{Argument, AsCommand};
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:commande:envoyer', description: 'Ajouter un panier à une commande ouverte et réserver ses ingrédients.')]
final readonly class EnvoyerCommandeCommand
{
    public function __construct(private EntityManagerInterface $em, private PriseCommande $prise)
    {
    }

    public function __invoke(#[Argument('ID de la commande ouverte')] int $commande, #[Argument('IDs des offres, avec :option,option pour un menu')] array $articles, SymfonyStyle $io): int
    {
        $tablee = $this->em->find(Commande::class, $commande) ?? throw new \DomainException('Commande inconnue.');
        $panier = [];
        foreach ($articles as $article) {
            if (!preg_match('/^(\d+)(?::(\d+(?:,\d+)*))?$/D', $article, $ids)) {
                throw new \DomainException('Format attendu : offre ou offre:option,option.');
            }
            $offre = $this->em->find(OffreCarte::class, $ids[1]) ?? throw new \DomainException('Offre inconnue.');
            $choix = [];
            foreach (isset($ids[2]) ? explode(',', $ids[2]) : [] as $id) {
                $choix[] = $this->em->find(OptionMenu::class, $id) ?? throw new \DomainException('Option inconnue.');
            }
            $panier[] = ['offre' => $offre, 'choix' => $choix];
        }
        $portions = $this->prise->envoyer($tablee, $panier);
        foreach ($portions as $portion) {
            $io->writeln('Portion '.$portion->getId().' : '.$portion->libellePlat);
        }

        return 0;
    }
}
