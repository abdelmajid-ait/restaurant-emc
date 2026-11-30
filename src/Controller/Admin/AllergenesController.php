<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Admin\Rubrique;
use App\Allergenes\GestionAllergenes;
use App\Entity\ProduitAchete;
use App\Form\VerificationAllergenesType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{Request, Response};
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/produits/{id:produit<\d+>}/allergenes')]
final class AllergenesController extends AbstractController
{
    #[Route('', name: 'admin_allergenes', methods: ['GET', 'POST'])]
    public function fiche(ProduitAchete $produit, Request $request, GestionAllergenes $gestion): Response
    {
        $catalogue = $gestion->catalogue();
        $mentions = $gestion->mentions($produit);
        $saisie = [];
        foreach ($catalogue as $code => $allergene) {
            $saisie['a'.$allergene->getId()] = $mentions[$code]->mention ?? 'NON_MENTIONNE';
        }
        $form = $this->createForm(VerificationAllergenesType::class, ['mentions' => $saisie, 'revision' => (string) $produit->revisionAllergenes], [
            'catalogue' => $catalogue, 'csrf_token_id' => 'verifier-allergenes-'.$produit->getId(),
        ]);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $controle = $form->getData();
            $valeurs = [];
            foreach ($catalogue as $code => $allergene) {
                $valeurs[$code] = $controle['mentions']['a'.$allergene->getId()];
            }
            try {
                $gestion->verifier($produit, $controle['revision'], $valeurs, $controle['source'], $this->getUser());
                $this->addFlash('succes', 'Vérification enregistrée. Les mentions de la carte sont à jour.');
            } catch (\DomainException $erreur) {
                $this->addFlash('erreur', $erreur->getMessage());
            }

            return $this->redirectToRoute('admin_allergenes', ['id' => $produit->getId()], 303);
        }

        return $this->render('admin/allergenes.html.twig', ['rubriques' => Rubrique::cases(), 'rubrique' => Rubrique::Produits,
            'produit' => $produit, 'mentions' => $mentions, 'form' => $form]);
    }

    #[Route('/synchroniser', name: 'admin_allergenes_sync', methods: ['POST'])]
    public function synchroniser(ProduitAchete $produit, Request $request, GestionAllergenes $gestion): Response
    {
        if (!$this->isCsrfTokenValid('off-'.$produit->getId(), $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton de synchronisation expiré.');
        }
        try {
            $gestion->synchroniser($produit, $request->request->getString('revision'));
            $this->addFlash('info', 'Open Food Facts : '.$produit->releveOff['etat'].'.');
        } catch (\DomainException $erreur) {
            $this->addFlash('erreur', $erreur->getMessage());
        }

        return $this->redirectToRoute('admin_allergenes', ['id' => $produit->getId()], 303);
    }
}
