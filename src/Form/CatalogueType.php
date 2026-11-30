<?php

declare(strict_types=1);

namespace App\Form;

use App\Admin\Rubrique;
use App\Entity\{Carte, Fournisseur, Ingredient, Menu, Recette, Unite};
use App\Repository\RecetteRepository;
use Doctrine\ORM\EntityRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\{CheckboxType, ChoiceType, CollectionType, DateTimeType, DateType, IntegerType, PasswordType, TextType};
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

final class CatalogueType extends AbstractType
{
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setRequired('rubrique')->setAllowedTypes('rubrique', Rubrique::class);
        $resolver->setDefaults(['composition_figee' => false, 'reference_figee' => false, 'role_fige' => false]);
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $rubrique = $options['rubrique'];
        $texte = ['empty_data' => ''];
        $date = ['widget' => 'single_text', 'input' => 'datetime_immutable'];
        $collection = ['allow_add' => true, 'allow_delete' => true, 'by_reference' => false, 'entry_options' => ['label' => false]];
        if (property_exists($options['data_class'], 'nom')) {
            $builder->add('nom', TextType::class, ['label' => 'Nom'] + $texte);
        }
        switch ($rubrique) {
            case Rubrique::Ingredients:
                $builder->add('uniteStock', EntityType::class, [
                    'class' => Unite::class, 'label' => 'Unité de stock', 'disabled' => $options['reference_figee'],
                    'query_builder' => static fn (EntityRepository $r) => $r->createQueryBuilder('u')
                        ->where('u.symbole IN (:symboles)')->setParameter('symboles', ['g', 'mL', 'pièce']),
                ]);
                $builder->add('seuil', DecimalType::class, ['label' => 'Seuil de réapprovisionnement']);
                break;
            case Rubrique::Produits:
                $builder->add('ingredient', EntityType::class, ['class' => Ingredient::class, 'label' => 'Ingrédient stocké', 'disabled' => $options['reference_figee']]);
                $builder->add('contenu', DecimalType::class, ['label' => 'Contenu d’un conditionnement en unité de stock']);
                $builder->add('ean', TextType::class, ['label' => 'Code EAN (8 ou 13 chiffres)', 'required' => false]);
                $builder->add('utilisable', CheckboxType::class, ['label' => 'Référence utilisable en cuisine', 'required' => false]);
                break;
            case Rubrique::Allergenes:
                $builder->add('code', TextType::class, ['label' => 'Code unique (ex. SARRASIN)'] + $texte);
                break;
            case Rubrique::Fournisseurs:
                $builder->add('contact', TextType::class, $texte);
                break;
            case Rubrique::Achats:
                $builder->add('fournisseur', EntityType::class, ['class' => Fournisseur::class]);
                $builder->add('reference', TextType::class, ['label' => 'Référence du bon de livraison'] + $texte);
                $builder->add('dateReception', DateTimeType::class, ['label' => 'Réception le'] + $date);
                $builder->add('lignes', CollectionType::class, ['entry_type' => LigneReceptionType::class, 'label' => 'Produits reçus'] + $collection);
                break;
            case Rubrique::Bases:
            case Rubrique::Plats:
                $plat = $rubrique === Rubrique::Plats;
                if ($plat) {
                    $builder->add('categorie', ChoiceType::class, ['label' => 'Catégorie', 'choices' => ['Entrée' => 'ENTREE', 'Plat principal' => 'PRINCIPAL', 'Dessert' => 'DESSERT']]);
                }
                $builder->add('rendement', DecimalType::class, ['label' => 'Quantité produite par la recette', 'disabled' => $options['composition_figee']]);
                $builder->add('unite', EntityType::class, [
                    'class' => Unite::class, 'label' => 'Unité du rendement',
                    'disabled' => $options['composition_figee'] || $options['reference_figee'],
                    'query_builder' => static fn (EntityRepository $r) => $r->createQueryBuilder('u')
                        ->where($plat ? 'u.dimension = :d' : 'u.dimension <> :d')->setParameter('d', 'PORTION'),
                ]);
                $builder->add('composants', CollectionType::class, ['entry_type' => ComposantType::class, 'disabled' => $options['composition_figee'], 'label' => 'Composition pour ce rendement'] + $collection);
                break;
            case Rubrique::Menus:
                $builder->add('etapes', CollectionType::class, ['entry_type' => EtapeType::class, 'label' => 'Étapes et plats au choix'] + $collection);
                break;
            case Rubrique::Cartes:
                $builder->add('debut', DateType::class, ['label' => 'Valable du'] + $date);
                $builder->add('fin', DateType::class, ['label' => 'Au (facultatif)', 'required' => false] + $date);
                break;
            case Rubrique::Offres:
                $cible = ['disabled' => $options['reference_figee']];
                $builder->add('carte', EntityType::class, ['class' => Carte::class] + $cible);
                $builder->add('plat', EntityType::class, [
                    'class' => Recette::class, 'required' => false, 'placeholder' => '—',
                    'query_builder' => static fn (RecetteRepository $r) => $r->parType('PLAT'),
                ] + $cible);
                $builder->add('menu', EntityType::class, ['class' => Menu::class, 'label' => 'Ou menu', 'required' => false, 'placeholder' => '—'] + $cible);
                $builder->add('prixHt', DecimalType::class, ['label' => 'Prix de vente HT (MAD)']);
                break;
            case Rubrique::Tables:
                $builder->add('numero', IntegerType::class, ['label' => 'Numéro de table', 'constraints' => [new Assert\Range(min: 1, max: 2147483647)]]);
                $builder->add('capacite', IntegerType::class, ['label' => 'Nombre de places']);
                break;
            case Rubrique::Utilisateurs:
                $nouveau = $builder->getData()->getId() === null;
                $builder->add('identifiant', TextType::class, $texte);
                $builder->add('role', ChoiceType::class, [
                    'label' => 'Rôle', 'disabled' => $options['role_fige'],
                    'choices' => ['Serveur' => 'ROLE_SERVEUR', 'Cuisine' => 'ROLE_CUISINE', 'Gérant' => 'ROLE_GERANT'],
                ]);
                $contraintes = [new Assert\Length(min: 12, max: 128)];
                if ($nouveau) {
                    $contraintes[] = new Assert\NotBlank();
                }
                $builder->add('motDePasse', PasswordType::class, [
                    'label' => 'Mot de passe', 'mapped' => false, 'required' => $nouveau, 'constraints' => $contraintes,
                    'attr' => ['autocomplete' => 'new-password'],
                    'help' => $nouveau ? 'Au moins 12 caractères.' : 'Laisser vide pour conserver le mot de passe.',
                ]);
                break;
        }
    }
}
