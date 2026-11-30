<?php

declare(strict_types=1);

namespace App\Allergenes;

use App\Entity\{Allergene, MentionAllergene, ProduitAchete, Utilisateur};
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\{EntityManagerInterface, Query};

final readonly class GestionAllergenes
{
    public function __construct(private EntityManagerInterface $em, private OpenFoodFacts $off)
    {
    }

    /** @return array<string, Allergene> Indexé par code métier, y compris les références déjà en base. */
    public function catalogue(): array
    {
        return $this->em->createQueryBuilder()->select('a')->from(Allergene::class, 'a', 'a.code')
            ->orderBy('a.nom')->getQuery()->getResult();
    }

    /** @return array<string, MentionAllergene> */
    public function mentions(ProduitAchete $produit): array
    {
        $lignes = $this->em->createQueryBuilder()->select('m', 'a')->from(MentionAllergene::class, 'm')
            ->join('m.allergene', 'a')->where('m.produit = :produit')->setParameter('produit', $produit)
            ->orderBy('a.nom')->getQuery()->setHint(Query::HINT_REFRESH, true)->getResult();
        $mentions = [];
        foreach ($lignes as $ligne) {
            $mentions[$ligne->allergene->code] = $ligne;
        }

        return $mentions;
    }

    public function synchroniser(ProduitAchete $produit, string $revision): void
    {
        $this->verifierRevision($produit, $revision);
        // Le réseau ne doit pas retenir un verrou sur le catalogue pendant le service.
        $releve = $this->off->rechercher($produit->ean);
        $this->em->getConnection()->transactional(function () use ($produit, $revision, $releve): void {
            $this->verrouiller($produit, $revision);
            if ($produit->ean !== $releve['ean']) {
                throw new \DomainException('Le code-barres a changé pendant la recherche. Relancez la synchronisation.');
            }
            $mentions = $this->mentions($produit);
            $controle = [];
            foreach ($mentions as $code => $ligne) {
                if ($ligne->mentionVerifiee !== null) {
                    $controle[$code] = $ligne->mentionVerifiee;
                }
            }
            $observees = [];
            foreach ($releve['mentions'] as $code => $valeur) {
                $allergene = $this->referenceOff($code);
                $cle = $allergene->code;
                $observees[$cle] = $valeur;
                $ligne = $mentions[$cle] ?? $this->nouvelleMention($produit, $allergene);
                $ligne->mention = MentionAllergene::plusForte($mentions[$cle]->mention ?? null, $valeur);
            }
            $exploitable = $releve['etat'] === OpenFoodFacts::EXPLOITABLE;
            // Un champ absent n’est pas une contradiction. Une mention positive divergente en est une.
            $divergence = $exploitable ? $controle != $observees : array_diff_assoc($observees, $controle) !== [];
            if ($produit->verifieLe !== null && $divergence) {
                $produit->etatAllergenes = 'CONFLIT';
            } elseif (!$exploitable && $produit->etatAllergenes !== 'CONFLIT') {
                $produit->etatAllergenes = 'A_VERIFIER';
            }
            $produit->releveOff = $releve;
            $produit->synchroniseLe = new \DateTimeImmutable();
            ++$produit->revisionAllergenes;
            $this->em->flush();
        });
    }

    /** @param array<string, string> $saisie Une décision explicite pour chaque code du référentiel. */
    public function verifier(ProduitAchete $produit, string $revision, array $saisie, string $source, Utilisateur $gerant): void
    {
        $source = trim($source);
        if ($source === '' || mb_strlen($source) > 200 || $gerant->role !== 'ROLE_GERANT') {
            throw new \DomainException('La vérification exige une source identifiée et un gérant.');
        }
        $this->em->getConnection()->transactional(function () use ($produit, $revision, $saisie, $source, $gerant): void {
            $this->verrouiller($produit, $revision);
            $catalogue = $this->catalogue();
            if (array_diff_key($catalogue, $saisie) || array_diff_key($saisie, $catalogue) || array_diff($saisie, [...MentionAllergene::TYPES, 'NON_MENTIONNE'])) {
                throw new \DomainException('Relisez toutes les mentions du référentiel avant de valider.');
            }
            $mentions = $this->mentions($produit);
            foreach ($catalogue as $code => $allergene) {
                if ($saisie[$code] === 'NON_MENTIONNE') {
                    if (isset($mentions[$code])) {
                        $this->em->remove($mentions[$code]);
                    }
                    continue;
                }
                $ligne = $mentions[$code] ?? $this->nouvelleMention($produit, $allergene);
                $ligne->mention = $ligne->mentionVerifiee = $saisie[$code];
            }
            $produit->etatAllergenes = 'VERIFIE';
            $produit->sourceAllergenes = $source;
            $produit->verifieLe = new \DateTimeImmutable();
            $produit->validateur = $gerant;
            ++$produit->revisionAllergenes;
            $this->em->flush();
        });
    }

    private function referenceOff(string $code): Allergene
    {
        // La collation de la base fait foi, y compris pour les anciens codes (ex. « LAIT »).
        $repo = $this->em->getRepository(Allergene::class);
        $allergene = $repo->findOneBy(['code' => $code]);
        if ($allergene !== null) {
            return $allergene;
        }
        $this->em->getConnection()->executeStatement('INSERT INTO allergene (code, nom) VALUES (?, ?) ON DUPLICATE KEY UPDATE id = id', [$code, $code]);

        return $repo->findOneBy(['code' => $code]);
    }

    private function nouvelleMention(ProduitAchete $produit, Allergene $allergene): MentionAllergene
    {
        $ligne = new MentionAllergene();
        $ligne->produit = $produit;
        $ligne->allergene = $allergene;
        $this->em->persist($ligne);

        return $ligne;
    }

    private function verrouiller(ProduitAchete $produit, string $revision): void
    {
        $this->em->refresh($produit, LockMode::PESSIMISTIC_WRITE);
        $this->verifierRevision($produit, $revision);
    }

    private function verifierRevision(ProduitAchete $produit, string $revision): void
    {
        if ((string) $produit->revisionAllergenes !== $revision) {
            throw new \DomainException('La fiche a changé. Relisez les mentions avant de recommencer.');
        }
    }
}
