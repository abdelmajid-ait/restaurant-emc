<?php

declare(strict_types=1);

namespace App\Controller;

use App\Allergenes\AllergenesCarte;
use App\Repository\OffreCarteRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class CarteController extends AbstractController
{
    #[Route('/carte', name: 'carte_du_jour', methods: ['GET'])]
    public function consulter(OffreCarteRepository $carte, AllergenesCarte $allergenes): Response
    {
        $offres = $carte->enVente();

        return $this->render('carte/index.html.twig', ['offres' => $offres, 'allergenes' => $allergenes->fiches($offres)]);
    }
}
