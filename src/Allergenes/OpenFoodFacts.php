<?php

declare(strict_types=1);

namespace App\Allergenes;

use App\Entity\{Allergene, MentionAllergene, ProduitAchete};
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final readonly class OpenFoodFacts
{
    public const EXPLOITABLE = 'Fiche exploitable';

    public function __construct(private HttpClientInterface $client)
    {
    }

    /** @return array{ean: ?string, etat: string, mentions: array<string, string>, inconnus: list<string>} */
    public function rechercher(?string $ean): array
    {
        $releve = ['ean' => $ean, 'etat' => 'Code-barres absent ou invalide', 'mentions' => [], 'inconnus' => []];
        if ($ean === null || !ProduitAchete::codeBarresValide($ean)) {
            return $releve;
        }
        try {
            $reponse = $this->client->request('GET', 'https://world.openfoodfacts.org/api/v2/product/'.$ean.'.json', [
                'query' => ['fields' => 'code,allergens_tags,traces_tags'],
                'headers' => ['Accept' => 'application/json', 'User-Agent' => 'RestaurantEMC/1.0 (+https://github.com/abdelmajid-ait/restaurant-emc)'],
                'timeout' => 4, 'max_duration' => 7, 'max_redirects' => 0,
            ]);
            $statut = $reponse->getStatusCode();
            if ($statut !== 200) {
                $releve['etat'] = $statut === 404 ? 'Produit introuvable' : 'Service indisponible';

                return $releve;
            }
            $fiche = json_decode($reponse->getContent(false), flags: JSON_THROW_ON_ERROR);
        } catch (TransportExceptionInterface) {
            $releve['etat'] = 'Service indisponible';

            return $releve;
        } catch (\JsonException) {
            $releve['etat'] = 'Réponse illisible';

            return $releve;
        }
        if (in_array($fiche->status ?? null, [0, '0'], true)) {
            $releve['etat'] = 'Produit introuvable';

            return $releve;
        }
        $releve['etat'] = 'Fiche incomplète ou ambiguë';
        $produit = $fiche->product ?? null;
        if (!is_object($produit) || ($fiche->code ?? $ean) !== $ean || ($produit->code ?? $ean) !== $ean) {
            return $releve;
        }
        $complete = in_array($fiche->status ?? null, [1, '1'], true);
        foreach (['allergens_tags' => 'CONTIENT', 'traces_tags' => 'TRACE'] as $champ => $mention) {
            if (!is_array($produit->$champ ?? null)) {
                $complete = false;
                continue;
            }
            foreach ($produit->$champ as $tag) {
                $code = is_string($tag) ? Allergene::TAXONOMIE_OFF[$tag] ?? null : null;
                if ($code === null) {
                    $complete = false;
                    if (is_string($tag) && $tag !== '') {
                        $releve['inconnus'][] = $tag;
                    }
                    continue;
                }
                $connue = $releve['mentions'][$code] ?? null;
                if ($connue !== null && $connue !== $mention) {
                    $complete = false;
                }
                $releve['mentions'][$code] = MentionAllergene::plusForte($connue, $mention);
            }
        }
        if ($complete && $releve['mentions'] !== []) {
            $releve['etat'] = self::EXPLOITABLE;
        }

        return $releve;
    }
}
