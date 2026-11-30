<?php

declare(strict_types=1);

namespace App\Domain;

use App\Entity\{MouvementStock, PortionCuisine, Utilisateur};
use App\Repository\RecetteRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

final readonly class ServiceCuisine
{
    public function __construct(private EntityManagerInterface $em, private StockIngredients $stock, private RecetteRepository $recettes, private CalculBesoins $calcul)
    {
    }

    public function passer(PortionCuisine $portion, string $statut, Utilisateur $auteur, ?\DateTimeImmutable $date = null): void
    {
        $this->em->getConnection()->transactional(function () use ($portion, $statut, $auteur, $date): void {
            $this->em->refresh($portion, LockMode::PESSIMISTIC_WRITE);
            if ($portion->statut === $statut) {
                return;
            }
            $date ??= new \DateTimeImmutable();
            if ($statut === 'EN_PREPARATION' && $portion->statut === 'EN_ATTENTE') {
                $portion->commenceeLe = $date;
            } elseif ($statut === 'PRET' && $portion->statut === 'EN_PREPARATION') {
                $portion->preteLe = $date;
            } elseif ($statut === 'SERVI' && $portion->statut === 'PRET') {
                $this->imputer($portion, $auteur, $date);
            } elseif ($statut !== 'ANNULE' || !in_array($portion->statut, PortionCuisine::EN_COURS, true)) {
                throw new \DomainException('Transition de portion interdite : '.$portion->statut.' → '.$statut.'.');
            }
            $portion->statut = $statut;
            $this->em->flush();
        });
    }

    private function imputer(PortionCuisine $portion, Utilisateur $auteur, \DateTimeImmutable $date): void
    {
        // Tant que la portion est active, le back-office fige ce plat et ses bases.
        $this->recettes->relireCompositions();
        $besoins = $this->calcul->recette($portion->plat);
        $this->stock->verifierSortie($besoins);
        $cout = '0';
        foreach ($besoins as ['ingredient' => $ingredient, 'quantite' => $quantite]) {
            $sortie = MouvementStock::auCump('SERVICE', $ingredient, bcsub('0', $quantite, 6), $auteur, $date);
            $sortie->portion = $portion;
            $this->em->persist($sortie);
            $cout = bcadd($cout, bcmul($quantite, $sortie->coutUnitaireHt, 12), 12);
        }
        $portion->coutMatiereHt = bcadd($cout, '0', 6);
        $portion->servieLe = $date;
    }
}
