<?php

declare(strict_types=1);

namespace App\Controller;

use App\Domain\GestionTables;
use App\Entity\{Commande, TableSalle};
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{Request, Response};
use Symfony\Component\Routing\Attribute\Route;

#[Route('/salle')]
final class SalleController extends AbstractController
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    #[Route('', name: 'salle_accueil', methods: ['GET'])]
    public function accueil(): Response
    {
        $parTable = [];
        $ouvertes = $this->em->getRepository(Commande::class)->createQueryBuilder('c')
            ->addSelect('s')->join('c.serveur', 's')->where('c.etat = :etat')->setParameter('etat', 'OUVERTE')
            ->orderBy('c.ouverteLe', 'ASC')->addOrderBy('c.id', 'ASC')->getQuery()->getResult();
        foreach ($ouvertes as $commande) {
            $parTable[$commande->tableSalle->getId()][] = $commande;
        }

        return $this->render('salle/accueil.html.twig', [
            'tables' => $this->em->getRepository(TableSalle::class)->findBy([], ['numero' => 'ASC']),
            'ouvertes' => $parTable,
        ]);
    }

    #[Route('/tables/{id:table<\d+>}/ouvrir', name: 'salle_ouvrir', methods: ['POST'])]
    public function ouvrir(TableSalle $table, Request $request, GestionTables $gestion): Response
    {
        if (!$this->isCsrfTokenValid('ouvrir-'.$table->getId(), $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton de validation expiré.');
        }
        try {
            $couverts = filter_var($request->request->get('couverts'), FILTER_VALIDATE_INT);
            if ($couverts === false || $couverts < 1) {
                throw new \DomainException('Saisissez un nombre entier positif de couverts.');
            }
            $commande = $gestion->ouvrir($table, $couverts, $this->getUser());

            return $this->redirectToRoute('salle_commande', ['id' => $commande->getId()], 303);
        } catch (\DomainException $e) {
            $this->addFlash('erreur', $e->getMessage());

            return $this->redirectToRoute('salle_accueil', [], 303);
        }
    }
}
