<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\{EtapeMenu, Recette};
use App\Repository\RecetteRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\{IntegerType, TextType};
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

final class EtapeType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $entierPositif = ['attr' => ['min' => 1], 'constraints' => [new Assert\Range(min: 1, max: 2147483647)]];
        $builder
            ->add('nom', TextType::class, ['label' => 'Nom de l’étape', 'empty_data' => ''])
            ->add('position', IntegerType::class, $entierPositif)
            ->add('poids', IntegerType::class, ['label' => 'Poids dans le prix du menu'] + $entierPositif)
            ->add('plats', EntityType::class, [
                'class' => Recette::class, 'query_builder' => static fn (RecetteRepository $r) => $r->parType('PLAT'),
                'multiple' => true, 'by_reference' => false, 'label' => 'Choix autorisés',
                'help' => 'Sélection multiple : Ctrl ou Cmd + clic.',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => EtapeMenu::class]);
    }
}
