<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Allergenes\OpenFoodFacts;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\Exception\TransportException;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\{JsonMockResponse, MockResponse};

final class OpenFoodFactsTest extends TestCase
{
    private const EAN = '01234565';

    public function testRechercheV2ParCodeBarresEtDistinctionEntrePresenceEtTrace(): void
    {
        $reponse = new JsonMockResponse(['status' => 1, 'code' => self::EAN, 'product' => [
            'code' => self::EAN, 'allergens_tags' => ['en:milk', 'en:gluten'], 'traces_tags' => ['en:nuts'],
        ]]);
        $client = new MockHttpClient($reponse);
        $releve = (new OpenFoodFacts($client))->rechercher(self::EAN);
        self::assertSame(OpenFoodFacts::EXPLOITABLE, $releve['etat']);
        self::assertSame(['Lait' => 'CONTIENT', 'Gluten' => 'CONTIENT', 'Fruits à coque' => 'TRACE'], $releve['mentions']);
        self::assertSame('GET', $reponse->getRequestMethod());
        self::assertStringStartsWith('https://world.openfoodfacts.org/api/v2/product/'.self::EAN.'.json?', $reponse->getRequestUrl());
        $options = $reponse->getRequestOptions();
        self::assertStringContainsString('RestaurantEMC/', implode(' ', $options['headers']));
        self::assertGreaterThan(0, $options['timeout']);
        self::assertLessThanOrEqual(10, $options['max_duration']);
        self::assertSame(1, $client->getRequestsCount());
    }

    public static function fichesIncertaines(): iterable
    {
        yield 'champs absents' => [[], [], []];
        yield 'deux listes vides' => [['allergens_tags' => [], 'traces_tags' => []], [], []];
        yield 'champ traces absent' => [['allergens_tags' => ['en:eggs']], ['Œufs' => 'CONTIENT'], []];
        yield 'texte au lieu de liste' => [['allergens_tags' => 'milk', 'traces_tags' => ['en:sesame-seeds']], ['Sésame' => 'TRACE'], []];
        yield 'tag non reconnu' => [['allergens_tags' => ['en:kiwi', 'fr:a-interpreter'], 'traces_tags' => []], ['Kiwi' => 'CONTIENT'], ['fr:a-interpreter']];
        yield 'présent et trace' => [['allergens_tags' => ['en:milk'], 'traces_tags' => ['en:milk', 'en:soybeans']], ['Lait' => 'CONTIENT', 'Soja' => 'TRACE'], []];
        yield 'autre référence' => [['code' => '2000000000015', 'allergens_tags' => ['en:milk'], 'traces_tags' => []], [], []];
        yield 'déclaration négative isolée' => [['allergens_tags' => ['en:none'], 'traces_tags' => []], [], ['en:none']];
    }

    #[DataProvider('fichesIncertaines')]
    public function testFicheIncompleteConserveLesMentionsIdentifiables(array $produit, array $mentions, array $inconnus): void
    {
        $client = new MockHttpClient(new JsonMockResponse(['status' => 1, 'product' => (object) $produit]));
        $releve = (new OpenFoodFacts($client))->rechercher(self::EAN);
        self::assertSame('Fiche incomplète ou ambiguë', $releve['etat']);
        self::assertSame($mentions, $releve['mentions']);
        self::assertSame($inconnus, $releve['inconnus']);
    }

    public static function reponsesEnEchec(): iterable
    {
        yield '404' => [new MockResponse('', ['http_code' => 404]), 'Produit introuvable'];
        yield 'statut OFF 0 en HTTP 200' => [new JsonMockResponse(['status' => 0]), 'Produit introuvable'];
        yield 'limite de débit' => [new MockResponse('', ['http_code' => 429]), 'Service indisponible'];
        yield '503' => [new MockResponse('', ['http_code' => 503]), 'Service indisponible'];
        yield 'JSON invalide' => [new MockResponse('<html>'), 'Réponse illisible'];
        yield 'délai de lecture dépassé' => [new MockResponse(['']), 'Service indisponible'];
        yield 'réseau coupé' => [static fn () => throw new TransportException('Réseau coupé'), 'Service indisponible'];
    }

    #[DataProvider('reponsesEnEchec')]
    public function testEchecDeRechercheSansExceptionNiDeclaration(MockResponse|callable $reponse, string $etat): void
    {
        $releve = (new OpenFoodFacts(new MockHttpClient($reponse)))->rechercher(self::EAN);
        self::assertSame($etat, $releve['etat']);
        self::assertSame([], $releve['mentions']);
    }

    public function testAucunAppelSansCodeExploitable(): void
    {
        $client = new MockHttpClient([]);
        $off = new OpenFoodFacts($client);
        foreach ([null, '', 'code illisible', '01234560'] as $ean) {
            self::assertSame('Code-barres absent ou invalide', $off->rechercher($ean)['etat']);
        }
        self::assertSame(0, $client->getRequestsCount());
    }
}
