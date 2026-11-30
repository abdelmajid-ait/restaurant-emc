<?php

declare(strict_types=1);

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

final class AccesController extends AbstractController
{
    #[Route('/', name: 'accueil', methods: ['GET'])]
    public function accueil(): Response
    {
        if (!$this->getUser()) {
            return $this->redirectToRoute('connexion');
        }
        if ($this->isGranted('ROLE_GERANT')) {
            return $this->redirectToRoute('admin_accueil');
        }

        if ($this->isGranted('ROLE_SERVEUR')) {
            return $this->redirectToRoute('salle_accueil');
        }
        if ($this->isGranted('ROLE_CUISINE')) {
            return $this->redirectToRoute('cuisine_accueil');
        }

        throw $this->createAccessDeniedException();
    }

    #[Route('/connexion', name: 'connexion', methods: ['GET', 'POST'])]
    public function connexion(AuthenticationUtils $auth): Response
    {
        return $this->render('acces/connexion.html.twig', ['identifiant' => $auth->getLastUsername(), 'erreur' => $auth->getLastAuthenticationError()]);
    }

    #[Route('/deconnexion', name: 'deconnexion', methods: ['POST'])]
    public function deconnexion(): never
    {
        throw new \LogicException('La déconnexion est prise en charge par le pare-feu Symfony.');
    }
}
