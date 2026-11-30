<?php

declare(strict_types=1);

namespace App\Command;

use App\Domain\InventairePhysique;
use App\Entity\{Ingredient, Inventaire, Utilisateur};
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\{Argument, AsCommand};
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:inventaire', description: 'Ouvrir, saisir, consulter, recompter ou valider un inventaire physique.')]
final readonly class InventaireCommand
{
    public function __construct(private EntityManagerInterface $em, private InventairePhysique $inventaires)
    {
    }

    public function __invoke(
        SymfonyStyle $io, #[Argument] string $action, #[Argument('Compte responsable à l’ouverture, sinon ID d’inventaire')] string $reference,
        #[Argument('IDs ingrédients à l’ouverture ; ingredient=quantité à la saisie')] array $valeurs = [],
    ): int {
        if ($action === 'ouvrir') {
            $compte = $this->em->getRepository(Utilisateur::class)->findOneBy(['identifiant' => $reference]) ?? throw new \DomainException('Compte inconnu.');
            $ingredients = [];
            foreach ($valeurs as $id) {
                if (!ctype_digit($id)) {
                    throw new \DomainException('Un ID d’ingrédient est attendu à l’ouverture.');
                }
                $ingredients[] = $this->em->find(Ingredient::class, $id) ?? throw new \DomainException('Ingrédient inconnu.');
            }
            $inventaire = $this->inventaires->ouvrir($compte, $ingredients);
        } else {
            if (!ctype_digit($reference) || ($action !== 'saisir' && $valeurs !== [])) {
                throw new \DomainException('Indiquer l’ID d’inventaire ; seule la saisie accepte des quantités.');
            }
            $inventaire = $this->em->find(Inventaire::class, $reference) ?? throw new \DomainException('Inventaire inconnu.');
            match ($action) {
                'saisir' => $this->inventaires->saisir($inventaire, $this->quantites($valeurs)),
                'recompter' => $this->inventaires->recompter($inventaire),
                'valider' => $this->inventaires->valider($inventaire),
                'consulter' => null,
                default => throw new \DomainException('Action d’inventaire inconnue.'),
            };
        }
        $io->section('Inventaire '.$inventaire->getId().' · '.$inventaire->etat);
        $lignes = [];
        foreach ($this->inventaires->lignes($inventaire) as $id => $ligne) {
            $lignes[] = [$id, $ligne->ingredient->nom, $ligne->ingredient->uniteStock, $ligne->theorique, $ligne->comptee ?? '—', $ligne->ecart() ?? '—'];
        }
        $io->table(['ID', 'Ingrédient', 'Unité', 'Théorique', 'Compté', 'Écart'], $lignes);

        return 0;
    }

    private function quantites(array $valeurs): array
    {
        $comptage = [];
        foreach ($valeurs as $valeur) {
            if (!preg_match('/^([1-9]\d*)=(.+)$/D', $valeur, $saisie) || isset($comptage[$saisie[1]])) {
                throw new \DomainException('Saisir chaque ingrédient une seule fois sous la forme id=quantité.');
            }
            $comptage[$saisie[1]] = $saisie[2];
        }

        return $comptage;
    }
}
