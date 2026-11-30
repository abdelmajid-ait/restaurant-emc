<?php

declare(strict_types=1);

namespace App\Domain;

use App\Entity\{Commande, PortionCuisine, TableSalle, Utilisateur};
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final readonly class GestionTables
{
    public function __construct(private EntityManagerInterface $em, private ValidatorInterface $validator)
    {
    }

    public function ouvrir(TableSalle $table, int $couverts, Utilisateur $serveur): Commande
    {
        return $this->em->getConnection()->transactional(function () use ($table, $couverts, $serveur): Commande {
            $this->em->refresh($table, LockMode::PESSIMISTIC_WRITE);
            if ($this->em->getRepository(Commande::class)->count(['tableSalle' => $table, 'etat' => 'OUVERTE']) > 0) {
                throw new \DomainException('Cette table a déjà une commande ouverte. Reprenez-la depuis le plan de salle.');
            }
            $commande = new Commande();
            $commande->tableSalle = $table;
            $commande->couverts = $couverts;
            $commande->serveur = $serveur;
            $erreurs = $this->validator->validate($commande);
            if (count($erreurs) > 0) {
                throw new \DomainException((string) $erreurs[0]->getMessage());
            }
            $this->em->persist($commande);
            $this->em->flush();

            return $commande;
        });
    }

    public function cloturer(Commande $commande): void
    {
        $this->em->getConnection()->transactional(function () use ($commande): void {
            // Même verrou que PriseCommande::envoyer : aucun bon supplémentaire après la clôture.
            $this->em->refresh($commande, LockMode::PESSIMISTIC_WRITE);
            if ($commande->etat === 'CLOTUREE') {
                return;
            }
            if ($commande->etat !== 'OUVERTE') {
                throw new \DomainException('Seule une commande ouverte peut être clôturée.');
            }
            $enCours = $this->em->getRepository(PortionCuisine::class)->createQueryBuilder('p')
                ->select('COUNT(p.id)')->join('p.ligne', 'l')->where('l.commande = :commande AND p.statut IN (:actifs)')
                ->setParameter('commande', $commande)->setParameter('actifs', PortionCuisine::EN_COURS)->getQuery()->getSingleScalarResult();
            if ((int) $enCours > 0) {
                throw new \DomainException('Des portions sont encore en cours pour cette table.');
            }
            $commande->etat = 'CLOTUREE';
            $commande->clotureeLe = new \DateTimeImmutable();
            $this->em->flush();
        });
    }
}
