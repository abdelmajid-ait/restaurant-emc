<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\{ComposantRecette, Ingredient, Recette, Unite};
use App\Repository\RecetteRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class ComposantType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('ingredient', EntityType::class, ['class' => Ingredient::class, 'label' => 'Ingrédient', 'required' => false, 'placeholder' => '—'])
            ->add('base', EntityType::class, ['class' => Recette::class, 'query_builder' => static fn (RecetteRepository $r) => $r->parType('BASE'), 'label' => 'Ou préparation de base', 'required' => false, 'placeholder' => '—'])
            ->add('quantite', DecimalType::class, ['label' => 'Quantité'])
            ->add('unite', EntityType::class, ['class' => Unite::class, 'label' => 'Unité', 'placeholder' => 'Choisir']);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => ComposantRecette::class]);
    }
}
