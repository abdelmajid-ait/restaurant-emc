<?php

declare(strict_types=1);

namespace App\Controller;

use App\Gestion\TableauDeBord;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class TableauDeBordController extends AbstractController
{
    #[Route('/tableau-de-bord', name: 'tableau_de_bord', methods: ['GET'])]
    public function __invoke(TableauDeBord $bilan): Response
    {
        return $this->render('gestion/tableau_de_bord.html.twig', [
            'ventes' => $bilan->ventes(), 'suggestions' => $bilan->reapprovisionnements(),
        ]);
    }
}
