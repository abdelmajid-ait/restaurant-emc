<?php

declare(strict_types=1);

namespace App\Controller;

use App\Allergenes\AllergenesCarte;
use App\Domain\{DisponibiliteStock, GestionTables, PriseCommande};
use App\Entity\Commande;
use App\Repository\{OffreCarteRepository, PortionCuisineRepository};
use App\Salle\PanierSalle;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{Request, Response};
use Symfony\Component\Routing\Attribute\Route;

#[Route('/salle/commandes/{id:commande<\d+>}')]
final class CommandeSalleController extends AbstractController
{
    public function __construct(private readonly PanierSalle $panier, private readonly OffreCarteRepository $carte)
    {
    }

    #[Route('', name: 'salle_commande', methods: ['GET'])]
    public function consulter(Commande $commande, DisponibiliteStock $stock, PortionCuisineRepository $portions, AllergenesCarte $allergenes): Response
    {
        $suivi = $portions->parLigne($commande);
        if ($commande->etat !== 'OUVERTE') {
            $this->panier->vider($commande);

            return $this->render('salle/commande.html.twig', ['commande' => $commande, 'suivi' => $suivi]);
        }
        $lignes = $this->panier->lignes($commande);
        $offres = $this->carte->enVente();
        $disponibles = $stock->disponibles();
        $blocage = null;
        try {
            $articles = $this->panier->articles($lignes, $offres);
            $disponibles = $this->panier->stockRestant($articles, $disponibles);
        } catch (\DomainException $e) {
            $blocage = $e->getMessage();
        }
        $parOffre = $parPlat = [];
        foreach ($offres as $offre) {
            if ($offre->plat) {
                $parOffre[$offre->getId()] = $parPlat[$offre->plat->getId()] ??= $stock->platDisponible($offre->plat, $disponibles);
                continue;
            }
            $parOffre[$offre->getId()] = $stock->menuDisponible($offre->menu, $disponibles);
            foreach ($offre->menu->getEtapes() as $etape) {
                foreach ($etape->getPlats() as $plat) {
                    $parPlat[$plat->getId()] ??= $stock->platDisponible($plat, $disponibles);
                }
            }
        }
        $total = '0.00';
        foreach ($lignes as $ligne) {
            $total = bcadd($total, $ligne['vente']['prixHt'], 2);
        }

        return $this->render('salle/commande.html.twig', [
            'commande' => $commande, 'suivi' => $suivi, 'panier' => $lignes, 'total' => $total,
            'offres' => $offres, 'dispoOffres' => $parOffre, 'dispoPlats' => $parPlat, 'blocage' => $blocage,
            'allergenes' => $allergenes->fiches($offres),
            'version' => $this->versionPanier($lignes),
        ]);
    }

    #[Route('/panier/ajouter/{offre<\d+>}', name: 'salle_ajouter', methods: ['POST'])]
    public function ajouter(Commande $commande, int $offre, Request $request): Response
    {
        $this->verifierJeton($request, 'panier-'.$commande->getId());
        try {
            $this->panier->ajouter($commande, $offre, $request->request->all('choix'));
            $this->addFlash('succes', 'Article ajouté au panier.');
        } catch (\DomainException $e) {
            $this->addFlash('erreur', $e->getMessage());
        }

        return $this->redirectToRoute('salle_commande', ['id' => $commande->getId()], 303);
    }

    #[Route('/panier/retirer/{cle<[a-f0-9]{16}>}', name: 'salle_retirer', methods: ['POST'])]
    public function retirer(Commande $commande, string $cle, Request $request): Response
    {
        $this->verifierJeton($request, 'panier-'.$commande->getId());
        $this->panier->retirer($commande, $cle);
        $this->addFlash('succes', 'Cette ligne n’est plus dans le panier.');

        return $this->redirectToRoute('salle_commande', ['id' => $commande->getId()], 303);
    }

    #[Route('/envoyer', name: 'salle_envoyer', methods: ['POST'])]
    public function envoyer(Commande $commande, Request $request, PriseCommande $prise): Response
    {
        $this->verifierJeton($request, 'envoyer-'.$commande->getId());
        $lignes = $this->panier->lignes($commande);
        try {
            if ($request->request->getString('version') !== $this->versionPanier($lignes)) {
                throw new \DomainException('Le panier a changé ou a déjà été envoyé. Vérifiez son contenu.');
            }
            $articles = $this->panier->articles($lignes, $this->carte->enVente());
            $portions = $prise->envoyer($commande, array_values($articles));
            $this->panier->vider($commande);
            $this->addFlash('succes', count($portions).' portion(s) envoyée(s) en cuisine.');
        } catch (\DomainException $e) {
            $this->addFlash('erreur', $e->getMessage());
        }

        return $this->redirectToRoute('salle_commande', ['id' => $commande->getId()], 303);
    }

    #[Route('/cloturer', name: 'salle_cloturer', methods: ['POST'])]
    public function cloturer(Commande $commande, Request $request, GestionTables $tables): Response
    {
        $this->verifierJeton($request, 'cloturer-'.$commande->getId());
        try {
            if ($this->panier->lignes($commande) !== []) {
                throw new \DomainException('Envoyez ou retirez les articles du panier avant de clôturer.');
            }
            $tables->cloturer($commande);
            $this->addFlash('succes', 'Commande clôturée. La table est libre.');

            return $this->redirectToRoute('salle_accueil', [], 303);
        } catch (\DomainException $e) {
            $this->addFlash('erreur', $e->getMessage());

            return $this->redirectToRoute('salle_commande', ['id' => $commande->getId()], 303);
        }
    }

    private function verifierJeton(Request $request, string $id): void
    {
        if (!$this->isCsrfTokenValid($id, $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Formulaire expiré. Rechargez la commande.');
        }
    }

    private function versionPanier(array $lignes): string
    {
        // Un double clic ou un vieil onglet ne peut pas envoyer le panier suivant.
        return hash('sha256', implode(',', array_keys($lignes)));
    }
}
