<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Admin\{EditionCatalogue, Rubrique};
use App\Allergenes\AllergenesCarte;
use App\Domain\ReceptionAchat;
use App\Entity\{Achat, Allergene, Ingredient, Menu, MouvementStock, ProduitAchete, Recette, Utilisateur};
use App\Form\CatalogueType;
use Doctrine\DBAL\Exception\ConstraintViolationException;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{Request, Response};
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin')]
final class CatalogueController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly EditionCatalogue $edition,
        private readonly AllergenesCarte $allergenes,
        private readonly UserPasswordHasherInterface $hasher,
    ) {
    }

    #[Route('', name: 'admin_accueil', methods: ['GET'])]
    public function accueil(): Response
    {
        return $this->render('admin/accueil.html.twig', [
            'rubriques' => Rubrique::cases(),
            'ingredients' => $this->em->getRepository(Ingredient::class)->count([]),
            'plats' => $this->em->getRepository(Recette::class)->count(['type' => 'PLAT']),
            'brouillons' => $this->em->getRepository(Achat::class)->count(['etat' => 'BROUILLON']),
        ]);
    }

    #[Route('/{rubrique}', name: 'admin_liste', methods: ['GET'])]
    public function liste(Rubrique $rubrique): Response
    {
        $repo = $this->em->getRepository($rubrique->classe());
        $objets = match ($rubrique) {
            Rubrique::Plats, Rubrique::Bases => $repo->parType($rubrique === Rubrique::Plats ? 'PLAT' : 'BASE')->getQuery()->getResult(),
            Rubrique::Achats => $repo->findBy([], ['dateReception' => 'DESC', 'id' => 'DESC']),
            Rubrique::Tables => $repo->findBy([], ['numero' => 'ASC']),
            default => $repo->findBy([], [property_exists($rubrique->classe(), 'nom') ? 'nom' : 'id' => 'ASC']),
        };
        $stocks = [];
        if ($rubrique === Rubrique::Ingredients) {
            $stocks = $this->em->getRepository(MouvementStock::class)->soldes();
        }

        return $this->render('admin/liste.html.twig', ['rubriques' => Rubrique::cases(), 'rubrique' => $rubrique, 'objets' => $objets, 'stocks' => $stocks]);
    }

    #[Route('/{rubrique}/nouveau', name: 'admin_creer', methods: ['GET', 'POST'])]
    #[Route('/{rubrique}/{id<\d+>}', name: 'admin_editer', methods: ['GET', 'POST'])]
    public function formulaire(Rubrique $rubrique, Request $request, ?int $id = null): Response
    {
        if ($request->isMethod('GET')) {
            return $this->editer($rubrique, $id, $request);
        }
        try {
            return $this->em->getConnection()->transactional(fn (): Response => $this->editer($rubrique, $id, $request));
        } catch (ConstraintViolationException) {
            $this->addFlash('erreur', 'Aucune modification enregistrée. Vérifiez les doublons et conservez les options déjà choisies dans une commande.');

            return $this->redirectToRoute('admin_liste', ['rubrique' => $rubrique->value], 303);
        }
    }

    private function editer(Rubrique $rubrique, ?int $id, Request $request): Response
    {
        $classe = $rubrique->classe();
        $ecriture = $request->isMethod('POST');
        if ($ecriture && $classe === Recette::class) {
            $this->edition->verrouillerRecettes();
        }
        $objet = $id === null ? new $classe() : $this->em->find($classe, $id, $ecriture ? LockMode::PESSIMISTIC_WRITE : LockMode::NONE);
        if ($objet === null) {
            throw $this->createNotFoundException();
        }
        if ($objet instanceof Recette) {
            $type = $rubrique === Rubrique::Bases ? 'BASE' : 'PLAT';
            if ($id !== null && $objet->type !== $type) {
                throw $this->createNotFoundException();
            }
            $objet->type = $type;
        }
        $lectureSeule = ($objet instanceof Achat && $objet->etat === 'VALIDE') || ($objet instanceof Allergene && $id !== null);
        $compositionFigee = $objet instanceof Recette && $this->edition->compositionEnService($objet);
        $form = $this->createForm(CatalogueType::class, $objet, [
            'data_class' => $classe, 'rubrique' => $rubrique, 'disabled' => $lectureSeule,
            'reference_figee' => $this->edition->referenceUtilisee($objet), 'composition_figee' => $compositionFigee,
            'role_fige' => $objet === $this->getUser(),
        ]);
        $eanAvantEdition = $objet instanceof ProduitAchete ? $objet->ean : null;
        $form->handleRequest($request);
        if (!$lectureSeule && $form->isSubmitted() && $form->isValid()) {
            if ($objet instanceof Utilisateur) {
                $motDePasse = $form->get('motDePasse')->getData();
                if ($motDePasse !== null && $motDePasse !== '') {
                    $objet->setPassword($this->hasher->hashPassword($objet, $motDePasse));
                }
            }
            if ($objet instanceof Menu) {
                $this->edition->preparerPositions($objet);
            }
            if ($objet instanceof ProduitAchete && $id !== null && $objet->ean !== $eanAvantEdition) {
                $objet->etatAllergenes = 'A_VERIFIER';
                ++$objet->revisionAllergenes;
            }
            $this->em->persist($objet);
            $this->em->flush();
            $this->addFlash('succes', 'Fiche enregistrée.');

            if ($objet instanceof Achat) {
                return $this->redirectToRoute('admin_editer', ['rubrique' => $rubrique->value, 'id' => $objet->getId()], 303);
            }

            return $this->redirectToRoute('admin_liste', ['rubrique' => $rubrique->value], 303);
        }

        return $this->render('admin/formulaire.html.twig', [
            'rubriques' => Rubrique::cases(), 'rubrique' => $rubrique, 'objet' => $objet, 'form' => $form,
            'lectureSeule' => $lectureSeule, 'compositionFigee' => $compositionFigee,
            'allergenes' => !$ecriture && $id !== null && ($objet instanceof Recette || $objet instanceof Menu) ? $this->allergenes->fiches([$objet]) : null,
        ]);
    }

    #[Route('/receptions/{id<\d+>}/valider', name: 'admin_valider_reception', methods: ['POST'])]
    public function validerReception(#[MapEntity(id: 'id')] Achat $achat, Request $request, ReceptionAchat $reception): Response
    {
        if (!$this->isCsrfTokenValid('reception-'.$achat->getId(), $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton de validation expiré.');
        }
        try {
            $reception->valider($achat, $this->getUser());
            $this->addFlash('succes', 'Réception validée. Le journal et les coûts d’achat sont à jour.');
        } catch (\DomainException $exception) {
            $this->addFlash('erreur', $exception->getMessage());
        }

        return $this->redirectToRoute('admin_editer', ['rubrique' => Rubrique::Achats->value, 'id' => $achat->getId()], 303);
    }
}
