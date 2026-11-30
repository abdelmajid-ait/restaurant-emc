<?php

declare(strict_types=1);

namespace App\Form;

use Symfony\Component\Form\AbstractTypeExtension;
use Symfony\Component\Form\CallbackTransformer;
use Symfony\Component\Form\Exception\TransformationFailedException;
use Symfony\Component\Form\Extension\Core\Type\{ChoiceType, DateTimeType, DateType, IntegerType};
use Symfony\Component\Form\FormBuilderInterface;

final class ChampObligatoireExtension extends AbstractTypeExtension
{
    public static function getExtendedTypes(): iterable
    {
        return [ChoiceType::class, DateType::class, DateTimeType::class, IntegerType::class];
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        if (!$options['required'] || $options['compound']) {
            return;
        }
        // Signaler la saisie vide avant que le mapper ne l'affecte à un int ou à une date non nullable.
        $builder->addModelTransformer(new CallbackTransformer(
            static fn (mixed $valeur): mixed => $valeur,
            static function (mixed $valeur): mixed {
                if ($valeur === null) {
                    $erreur = new TransformationFailedException();
                    $erreur->setInvalidMessage('Ce champ est obligatoire.');
                    throw $erreur;
                }

                return $valeur;
            },
        ));
    }
}
