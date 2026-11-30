<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\{Allergene, MentionAllergene, ProduitAchete, Recette};
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\{JsonMockResponse, MockResponse};
use Symfony\Contracts\HttpClient\HttpClientInterface;

final class AllergenesWebTest extends ServiceWebTestCase
{
    private const EAN = '2000000000022';

    public function testDuProduitAuxBasesImbriqueesEtAuxOptionsSurLaCartePubliqueEtEnSalle(): void
    {
        [$beurre, $farine] = $this->produitsRecus();
        $farine->ean = self::EAN;
        // Plat → sauce → liaison → farine. Le biscuit, lui, utilise directement la farine.
        $liaison = new Recette();
        $liaison->nom = 'Liaison à la farine';
        $liaison->type = 'BASE';
        $liaison->unite = $this->farine->uniteStock;
        $this->composer($liaison, $this->farine, '1', 'g');
        $this->em->persist($liaison);
        $composant = $this->base->getComposants()->last();
        $composant->ingredient = null;
        $composant->base = $liaison;
        $this->autreReferenceDeBeurre('Fruits à coque', true);
        $this->autreReferenceDeBeurre('Poisson', false);
        $offreMenu = $this->menuDeuxEtapes();
        $biscuit = $offreMenu->menu->getEtapes()->last()->getOptions()->first();
        $http = $this->simuler([$this->ficheOff(['en:gluten'], ['en:nuts'])]);

        $this->client->loginUser($this->compte('ROLE_GERANT'))->followRedirects();
        $this->client->request('GET', $this->url($beurre));
        $this->valider(['Lait' => 'CONTIENT']);
        $this->client->request('GET', '/admin/produits/'.$farine->getId());
        $this->client->clickLink('Consulter et vérifier les allergènes de '.$farine->nom);
        $this->client->submitForm('Synchroniser depuis Open Food Facts');
        self::assertSelectorTextContains('#releve-off', 'Fiche exploitable');
        self::assertSelectorTextContains('#mentions-produit', 'Information à confirmer');
        self::assertSelectorTextContains('#mentions-produit', 'Contient : Gluten');
        self::assertSelectorTextContains('#mentions-produit', 'Traces possibles : Fruits à coque');
        $this->valider(); // Le gérant a confirmé les deux mentions proposées, désormais vérifiées.
        self::assertSelectorTextContains('#mentions-produit', 'Information vérifiée');
        $this->client->request('GET', '/admin/plats/'.$this->offre->plat->getId());
        self::assertSelectorTextContains('.mentions-allergenes', 'Contient : Fruits à coque, Gluten, Lait');
        $this->client->submitForm('Déconnexion');

        $this->client->request('GET', '/carte');
        self::assertResponseIsSuccessful();
        $plat = '#offre-'.$this->offre->getId().' .mentions-allergenes';
        $menu = '#offre-'.$offreMenu->getId().' > .mentions-allergenes';
        $option = 'dd[data-option="'.$biscuit->getId().'"]';
        foreach ([$plat, $menu] as $section) {
            self::assertSelectorTextContains($section, 'Contient : Fruits à coque, Gluten, Lait');
            self::assertSelectorTextContains($section, 'Information à confirmer'); // L’autre beurre est encore utilisable.
            self::assertSelectorTextNotContains($section, 'Poisson'); // Référence retirée de la cuisine.
            self::assertSelectorTextNotContains($section, 'Traces possibles'); // CONTIENT l’emporte.
        }
        self::assertSelectorTextContains($option, 'Contient : Gluten');
        self::assertSelectorTextContains($option, 'Traces possibles : Fruits à coque');
        self::assertSelectorTextContains($option, 'Information vérifiée');
        self::assertSelectorTextNotContains($option, 'Lait');
        self::assertSelectorTextNotContains('main', 'sans allergène');

        $this->client->loginUser($this->auteur);
        $this->client->request('GET', '/salle');
        $this->client->submitForm('Ouvrir la table '.$this->commande->tableSalle->numero);
        self::assertRouteSame('salle_commande');
        self::assertSelectorTextContains($plat, 'Contient : Fruits à coque, Gluten, Lait');
        self::assertSelectorTextContains($option, 'Traces possibles : Fruits à coque');
        self::assertSame(1, $http->getRequestsCount());
    }

    public function testConflitCorrectionManuelleEtIndisponibiliteConserventLesSourcesEtLesMentionsConnues(): void
    {
        [$produit] = $this->produitsRecus();
        $produit->ean = self::EAN;
        $gerant = $this->compte('ROLE_GERANT');
        $this->simuler([
            $this->ficheOff(['en:milk'], ['en:gluten']), $this->ficheOff([], ['en:milk']),
            new MockResponse('', ['http_code' => 404]),
            new JsonMockResponse(['status' => 1, 'product' => ['allergens_tags' => ['en:eggs', 'fr:inconnu']]]),
            new MockResponse('', ['http_code' => 503]),
        ]);
        $this->client->loginUser($gerant)->followRedirects();
        $this->client->request('GET', $this->url($produit));
        $this->valider(['Lait' => 'TRACE']);
        $ancien = $this->formulaire('#controle-manuel form');
        $this->client->submitForm('Synchroniser depuis Open Food Facts');
        self::assertSelectorTextContains('#mentions-produit', 'Conflit avec le contrôle manuel');
        self::assertSelectorTextContains('#mentions-produit', 'Contient : Lait');
        self::assertSelectorTextContains('#mentions-produit', 'Traces possibles : Gluten');
        self::assertSelectorTextContains('#controle-manuel ul', 'Traces possibles : Lait');
        self::assertSelectorTextNotContains('#controle-manuel ul', 'Gluten');
        $produit = $this->em->find(ProduitAchete::class, $produit->getId());
        self::assertSame('Étiquette lot 42', $produit->sourceAllergenes);
        self::assertSame($gerant->getId(), $produit->validateur->getId());
        self::assertNotNull($produit->verifieLe);
        self::assertNotNull($produit->synchroniseLe);
        $this->client->submit($ancien, ['verification_allergenes[source]' => 'Ancienne fiche', 'verification_allergenes[confirme]' => '1']);
        self::assertSelectorTextContains('[role=alert]', 'La fiche a changé');
        self::assertSelectorTextContains('#mentions-produit', 'Conflit');

        $this->valider(['Gluten' => 'NON_MENTIONNE', 'Lait' => 'TRACE']);
        self::assertSelectorTextNotContains('#mentions-produit', 'Gluten');
        self::assertSelectorTextContains('#releve-off', 'Gluten'); // Le relevé brut reste consultable.
        $this->client->submitForm('Synchroniser depuis Open Food Facts');
        self::assertSelectorTextContains('#mentions-produit', 'Information vérifiée');
        $this->client->submitForm('Synchroniser depuis Open Food Facts');
        self::assertSelectorTextContains('#releve-off', 'Produit introuvable');
        self::assertSelectorTextContains('#mentions-produit', 'Information à confirmer');
        self::assertSelectorTextContains('#mentions-produit', 'Traces possibles : Lait');
        $this->client->submitForm('Synchroniser depuis Open Food Facts');
        self::assertSelectorTextContains('#releve-off', 'fr:inconnu');
        $this->client->submitForm('Synchroniser depuis Open Food Facts');
        self::assertSelectorTextContains('#releve-off', 'Service indisponible');
        $this->client->request('GET', '/carte');
        $plat = '#offre-'.$this->offre->getId();
        self::assertSelectorTextContains($plat, 'Information à confirmer');
        self::assertSelectorTextContains($plat, 'Contient : Œufs');
        self::assertSelectorTextContains($plat, 'Traces possibles : Lait');
        self::assertSelectorTextNotContains($plat, 'sans allergène');
    }

    public function testSansReferenceOuApresChangementDeCodeLaCarteSignaleLIncertitude(): void
    {
        [$produit] = $this->produitsRecus();
        $plat = $this->plat('Plat au beurre');
        $this->composer($plat, $this->beurre, '1', 'g');
        $offre = $this->offre($plat);
        $this->client->loginUser($this->compte('ROLE_GERANT'))->followRedirects();
        $this->client->request('GET', $this->url($produit));
        self::assertSelectorExists('#releve-off button[disabled]');
        $this->valider(); // Même sans EAN, le gérant peut lire l’étiquette.
        $section = '#offre-'.$offre->getId().' .mentions-allergenes';
        $this->client->request('GET', '/carte');
        self::assertSelectorTextSame($section, 'Aucune mention relevée sur les sources vérifiées.');
        $this->client->request('GET', '/admin/produits/'.$produit->getId());
        $this->client->submitForm('Enregistrer', ['catalogue[ean]' => self::EAN]);
        self::assertRouteSame('admin_liste');
        $this->client->request('GET', '/carte');
        self::assertSelectorTextSame($section, 'Information à confirmer.');
        $this->client->request('GET', $this->url($produit));
        $this->valider(['Lait' => 'CONTIENT']);
        $this->em->getConnection()->update('produit_achete', ['utilisable' => 0], ['id' => $produit->getId()]);
        $this->client->request('GET', '/carte');
        self::assertSelectorTextSame($section, 'Information à confirmer.');
    }

    public function testSeulLeGerantMuniDuJetonPeutSynchroniserOuValider(): void
    {
        [$produit] = $this->produitsRecus();
        $url = $this->url($produit);
        $http = $this->simuler([]);
        $this->client->request('GET', $url);
        self::assertResponseRedirects('/connexion');
        $this->client->loginUser($this->auteur);
        foreach ([$url, $url.'/synchroniser'] as $ecriture) {
            $this->client->request('POST', $ecriture);
            self::assertResponseStatusCodeSame(403);
        }
        $this->client->loginUser($this->compte('ROLE_GERANT'));
        $this->client->request('POST', $url.'/synchroniser', ['revision' => '0']);
        self::assertResponseStatusCodeSame(403);
        $this->client->request('GET', $url);
        $form = $this->formulaire('#controle-manuel form');
        $this->client->submit($form, ['verification_allergenes[_token]' => 'invalide', 'verification_allergenes[confirme]' => '1', 'verification_allergenes[source]' => 'Étiquette']);
        self::assertResponseStatusCodeSame(422);
        $this->client->request('GET', $url);
        $this->client->submitForm('Valider la vérification'); // Ni source ni confirmation de lecture.
        self::assertResponseStatusCodeSame(422);
        self::assertSame(0, $http->getRequestsCount());
        $produit = $this->em->find(ProduitAchete::class, $produit->getId());
        self::assertNull($produit->verifieLe);
    }

    public function testLeGerantPeutReporterUnAllergeneDeLEtiquetteInconnuDeLaTaxonomie(): void
    {
        [$produit] = $this->produitsRecus();
        $produit->ean = self::EAN;
        $this->simuler([$this->ficheOff(['fr:sarrasin'], [])]);
        $this->client->loginUser($this->compte('ROLE_GERANT'))->followRedirects();
        $this->client->request('GET', $this->url($produit));
        $this->client->submitForm('Synchroniser depuis Open Food Facts');
        self::assertSelectorTextContains('#releve-off', 'fr:sarrasin');
        self::assertSelectorTextContains('#mentions-produit', 'Information à confirmer');
        $this->client->clickLink('ajoutez-le au référentiel');
        $this->client->submitForm('Enregistrer', ['catalogue[code]' => 'TEST_SARRASIN', 'catalogue[nom]' => 'Sarrasin']);
        self::assertRouteSame('admin_liste', ['rubrique' => 'allergenes']);
        $this->client->request('GET', $this->url($produit));
        $this->valider(['TEST_SARRASIN' => 'CONTIENT']);
        $this->client->request('GET', '/carte');
        self::assertSelectorTextContains('#offre-'.$this->offre->getId(), 'Contient : Sarrasin');
    }

    public function testUnReleveTardifNePeutPasCorrespondreAuNouveauCodeBarres(): void
    {
        [$produit] = $this->produitsRecus();
        $produit->ean = self::EAN;
        $this->simuler(function () use ($produit): JsonMockResponse {
            $this->em->getConnection()->update('produit_achete', ['ean' => '2000000000039'], ['id' => $produit->getId()]);

            return $this->ficheOff(['en:milk'], []);
        });
        $this->client->loginUser($this->compte('ROLE_GERANT'))->followRedirects();
        $this->client->request('GET', $this->url($produit));
        $this->client->submitForm('Synchroniser depuis Open Food Facts');
        self::assertSelectorTextContains('[role=alert]', 'Le code-barres a changé');
        self::assertSelectorTextContains('#releve-off', '2000000000039');
        self::assertSelectorTextContains('#mentions-produit', 'Information à confirmer');
        self::assertSelectorTextNotContains('#mentions-produit', 'Lait');
    }

    public function testLeReleveReutiliseLeCodeExistantDuRestaurant(): void
    {
        [$produit] = $this->produitsRecus();
        $produit->ean = self::EAN;
        $this->em->getConnection()->update('allergene', ['code' => 'LAIT'], ['code' => 'Lait']);
        $this->simuler([$this->ficheOff([], ['en:milk'])]);
        $this->client->loginUser($this->compte('ROLE_GERANT'))->followRedirects();
        $this->client->request('GET', $this->url($produit));
        $this->valider(['LAIT' => 'TRACE']);
        $this->client->submitForm('Synchroniser depuis Open Food Facts');
        self::assertSelectorTextContains('#mentions-produit', 'Information vérifiée');
        self::assertSelectorCount(1, '#mentions-produit li');
        self::assertSelectorTextSame('#mentions-produit li', 'Traces possibles : Lait');
    }

    /** @return list<ProduitAchete> */
    private function produitsRecus(): array
    {
        return $this->livraisonInitiale->getLignes()->map(static fn ($ligne) => $ligne->produit)->getValues();
    }

    private function url(ProduitAchete $produit): string
    {
        return '/admin/produits/'.$produit->getId().'/allergenes';
    }

    private function simuler(array|callable $reponses): MockHttpClient
    {
        $http = self::getContainer()->get(HttpClientInterface::class);
        self::assertInstanceOf(MockHttpClient::class, $http);
        $http->setResponseFactory($reponses);

        return $http;
    }

    private function ficheOff(array $contient, array $traces): JsonMockResponse
    {
        return new JsonMockResponse(['status' => 1, 'product' => ['code' => self::EAN, 'allergens_tags' => $contient, 'traces_tags' => $traces]]);
    }

    private function valider(array $mentions = []): void
    {
        $champs = ['verification_allergenes[source]' => 'Étiquette lot 42', 'verification_allergenes[confirme]' => '1'];
        foreach ($mentions as $code => $valeur) {
            $allergene = $this->em->getRepository(Allergene::class)->findOneBy(['code' => $code]);
            $champs['verification_allergenes[mentions][a'.$allergene->getId().']'] = $valeur;
        }
        $this->client->submitForm('Valider la vérification', $champs);
        self::assertSelectorTextContains('#mentions-produit', 'Information vérifiée');
    }

    private function autreReferenceDeBeurre(string $code, bool $utilisable): void
    {
        $produit = new ProduitAchete();
        $produit->nom = 'Autre conditionnement';
        $produit->ingredient = $this->beurre;
        $produit->utilisable = $utilisable;
        $this->em->persist($produit);
        $ligne = new MentionAllergene();
        $ligne->produit = $produit;
        $ligne->allergene = $this->em->getRepository(Allergene::class)->findOneBy(['code' => $code]);
        $this->em->persist($ligne);
    }
}
