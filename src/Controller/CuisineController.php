<?php

declare(strict_types=1);

namespace App\Controller;

use App\Domain\{DisponibiliteStock, ServiceCuisine};
use App\Entity\PortionCuisine;
use App\Repository\PortionCuisineRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{Request, Response};
use Symfony\Component\Routing\Attribute\Route;

#[Route('/cuisine')]
final class CuisineController extends AbstractController
{
    #[Route('', name: 'cuisine_accueil', methods: ['GET'])]
    public function accueil(PortionCuisineRepository $portions, DisponibiliteStock $stock): Response
    {
        return $this->render('cuisine/accueil.html.twig', [
            'file' => $portions->fileDeCuisine(), 'alertes' => $stock->portionsAArbitrer($stock->disponibles()),
        ]);
    }

    #[Route('/portions/{id:portion<\d+>}/{statut<EN_PREPARATION|PRET|SERVI>}', name: 'cuisine_passer', methods: ['POST'])]
    public function passer(PortionCuisine $portion, string $statut, Request $request, ServiceCuisine $service): Response
    {
        if (!$this->isCsrfTokenValid('portion-'.$portion->getId(), $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton de validation expiré.');
        }
        try {
            $service->passer($portion, $statut, $this->getUser());
            $this->addFlash('succes', 'Statut mis à jour : '.$portion->libellePlat.'.');
        } catch (\DomainException $e) {
            $this->addFlash('erreur', $e->getMessage());
        }

        return $this->redirectToRoute('cuisine_accueil', [], 303);
    }
}
