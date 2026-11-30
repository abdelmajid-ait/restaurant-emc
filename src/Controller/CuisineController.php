<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\PortionCuisineRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/cuisine')]
final class CuisineController extends AbstractController
{
    #[Route('', name: 'cuisine_accueil', methods: ['GET'])]
    public function accueil(PortionCuisineRepository $portions): Response
    {
        return $this->render('cuisine/accueil.html.twig', ['file' => $portions->fileDeCuisine()]);
    }
}
