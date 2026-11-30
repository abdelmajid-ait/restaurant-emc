<?php

declare(strict_types=1);

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\{CheckboxType, ChoiceType, FormType, HiddenType, TextType};
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

final class VerificationAllergenesType extends AbstractType
{
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setRequired('catalogue')->setAllowedTypes('catalogue', 'array');
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $mentions = $builder->create('mentions', FormType::class, ['label' => 'Mentions sur la source contrôlée']);
        foreach ($options['catalogue'] as $allergene) {
            $mentions->add('a'.$allergene->getId(), ChoiceType::class, [
                'label' => $allergene->nom, 'placeholder' => false,
                'choices' => ['Non mentionné' => 'NON_MENTIONNE', 'Contient' => 'CONTIENT', 'Traces possibles' => 'TRACE'],
                'constraints' => [new Assert\NotBlank()],
            ]);
        }
        $builder->add($mentions)
            ->add('source', TextType::class, ['label' => 'Source du contrôle (étiquette ou fiche fournisseur, référence)',
                'constraints' => [new Assert\NotBlank(), new Assert\Length(max: 200)]])
            ->add('confirme', CheckboxType::class, ['label' => 'J’ai vérifié toutes les mentions sur cette source.',
                'constraints' => [new Assert\IsTrue(message: 'Confirmez la lecture de la source.')]])
            ->add('revision', HiddenType::class, ['constraints' => [new Assert\NotBlank()]]);
    }
}
