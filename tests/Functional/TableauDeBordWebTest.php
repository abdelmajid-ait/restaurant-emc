<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\{PortionCuisine, Utilisateur};
use Symfony\Component\DomCrawler\Crawler;

final class TableauDeBordWebTest extends ServiceWebTestCase
{
    public function testMenuPartiellementServiMargesFigeesEtDeuxClassementsDistincts(): void
    {
        $gerant = $this->compte('ROLE_GERANT');
        $menu = $this->menuDeuxEtapes();
        [$entree, $dessert] = $menu->menu->getEtapes()->getValues();
        $choix = [$entree->getOptions()->first(), $dessert->getOptions()->first()];
        $biscuit = $this->offre($choix[1]->plat);
        $biscuit->prixHt = '1.00';
        $this->farine->seuil = '3';
        $this->em->flush();
        $db = $this->em->getConnection();
        $recettesInitiales = (string) $db->fetchOne("SELECT COALESCE(SUM(part_prix_ht), 0) FROM portion_cuisine WHERE statut = 'SERVI'");
        $portions = $this->prise->envoyer($this->commande, [
            ['offre' => $menu, 'choix' => $choix], ['offre' => $biscuit], ['offre' => $biscuit], ['offre' => $this->offre],
        ]);
        $this->prete($portions[0]);
        $this->cuisine->passer($portions[0], 'SERVI', $this->auteur);
        $this->prete($portions[1]); // Le dessert à 10.00 n'est pas encore une recette réalisée.
        $this->client->loginUser($gerant);
        $page = $this->client->request('GET', '/tableau-de-bord');
        $plat = '#plat-'.$this->offre->plat->getId();
        self::assertSame(['1', '9.99', '11.000000', '-1.010000', '-1.010000'], $page->filter($plat.' td')->extract(['_text']));
        self::assertSelectorTextSame('#bilan .carte:nth-child(2) strong', bcadd($recettesInitiales, '9.99', 2));
        self::assertSelectorNotExists('#plat-'.$biscuit->plat->getId());
        self::assertSame(['g', '3.000000', '8.000000', '8.000000', '0.000000', '3.000000'],
            $page->filter('#ingredient-'.$this->farine->getId().' td')->each(static fn (Crawler $td): string => $td->text()));

        $auteur = $this->em->find(Utilisateur::class, $this->auteur->getId());
        foreach (array_slice($portions, 1) as $restante) {
            $restante = $this->em->find(PortionCuisine::class, $restante->getId());
            if ($restante->statut === 'EN_ATTENTE') {
                $this->cuisine->passer($restante, 'EN_PREPARATION', $auteur);
                $this->cuisine->passer($restante, 'PRET', $auteur);
            }
            $this->cuisine->passer($restante, 'SERVI', $auteur);
        }
        // Le catalogue et le CUMP courant ne sont pas la source de l'historique.
        $db->update('offre_carte', ['prix_ht' => '90.00'], ['id' => $menu->getId()]);
        $db->update('ingredient', ['cump' => '9.000000'], ['id' => $this->beurre->getId()]);
        $db->update('recette', ['nom' => 'Autre libellé'], ['id' => $this->offre->plat->getId()]);
        $page = $this->client->request('GET', '/tableau-de-bord');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextSame($plat.' th', 'Plat en sauce');
        self::assertSame(['2', '29.98', '22.000000', '7.980000', '3.990000'], $page->filter($plat.' td')->extract(['_text']));
        self::assertSame(['3', '12.00', '3.000000', '9.000000', '3.000000'], $page->filter('#plat-'.$biscuit->plat->getId().' td')->extract(['_text']));
        self::assertSelectorTextSame('#bilan .carte:nth-child(2) strong', bcadd($recettesInitiales, '41.98', 2));

        // Le top 5 peut aussi contenir les ventes déjà présentes dans la base de test.
        $ventes = $page->filter('#marges tbody tr')->each(static function (Crawler $ligne): array {
            return ['plat' => $ligne->filter('th')->text(), 'volume' => (int) $ligne->filter('td')->eq(0)->text(), 'recette' => $ligne->filter('td')->eq(1)->text()];
        });
        usort($ventes, static fn (array $a, array $b): int => ($b['volume'] <=> $a['volume']) ?: bccomp($b['recette'], $a['recette'], 2));
        self::assertSame(array_map(static fn (array $v): string => $v['plat'].' — '.$v['volume'].' portion(s)', array_slice($ventes, 0, 5)),
            $page->filter('#top-volume li')->extract(['_text']));
        usort($ventes, static fn (array $a, array $b): int => bccomp($b['recette'], $a['recette'], 2));
        self::assertSame(array_map(static fn (array $v): string => $v['plat'].' — '.$v['recette'].' MAD HT', array_slice($ventes, 0, 5)),
            $page->filter('#top-recettes li')->extract(['_text']));
    }

    public function testLeBesoinEstimeInclutLesReservationsADecouvertEtIgnoreLeSeuilExact(): void
    {
        $gerant = $this->compte('ROLE_GERANT');
        $this->beurre->seuil = '3';
        $this->farine->seuil = '6';
        $this->em->flush();
        $this->prise->envoyer($this->commande, [['offre' => $this->offre], ['offre' => $this->offre]]);
        $this->pertes->enregistrer($this->beurre, '2', 'g', 'CASSE', $this->auteur);
        $this->client->loginUser($gerant);
        $page = $this->client->request('GET', '/tableau-de-bord');
        self::assertSelectorTextContains('#reapprovisionnements thead', 'À recevoir (estimation)');
        self::assertSame(['g', '3.000000', '8.000000', '10.000000', '-2.000000', '5.000000'],
            $page->filter('#ingredient-'.$this->beurre->getId().' td')->each(static fn (Crawler $td): string => $td->text()));
        self::assertSelectorNotExists('#ingredient-'.$this->farine->getId());
        self::assertSelectorNotExists('#plat-'.$this->offre->plat->getId());
    }
}
