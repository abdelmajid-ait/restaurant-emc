<?php

declare(strict_types=1);

namespace App\Domain;

use App\Entity\{Ingredient, MouvementStock, Recette, Unite, Utilisateur};
use App\Repository\RecetteRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

final readonly class EnregistrementPerte
{
    public function __construct(
        private EntityManagerInterface $em, private StockIngredients $stock, private CalculBesoins $calcul,
        private RecetteRepository $recettes, private ConversionUnites $conversion,
    ) {
    }

    public function enregistrer(Ingredient|Recette $matiere, string $quantite, Unite|string $unite, string $motif, Utilisateur $auteur): void
    {
        Decimal::verifierQuantite($quantite);
        if (!in_array($motif, MouvementStock::MOTIFS_PERTE, true)) {
            throw new \DomainException('Motif de perte inconnu.');
        }
        $this->em->getConnection()->transactional(function () use ($matiere, $quantite, $unite, $motif, $auteur): void {
            if ($matiere instanceof Ingredient) {
                $this->stock->verrouiller([$matiere]);
                $besoins = [['ingredient' => $matiere, 'quantite' => $this->conversion->convertir($quantite, $unite, $matiere->uniteStock)]];
            } else {
                $this->recettes->verrouillerGraphe(LockMode::PESSIMISTIC_READ);
                $this->recettes->relireCompositions();
                if ($matiere->type !== 'BASE') {
                    throw new \DomainException('Une perte porte sur un ingrédient ou une préparation de base.');
                }
                $besoins = $this->calcul->recette($matiere, $quantite, $unite);
            }
            $this->stock->verifierSortie($besoins);
            $date = new \DateTimeImmutable();
            foreach ($besoins as ['ingredient' => $ingredient, 'quantite' => $perdue]) {
                $sortie = MouvementStock::auCump('PERTE', $ingredient, bcsub('0', $perdue, 6), $auteur, $date);
                $sortie->motif = $motif;
                $this->em->persist($sortie);
            }
            $this->em->flush();
        });
    }
}
