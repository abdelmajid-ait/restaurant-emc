<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\{LigneAchat, ProduitAchete};
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class LigneReceptionType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('produit', EntityType::class, ['class' => ProduitAchete::class, 'placeholder' => 'Choisir une référence'])
            ->add('quantiteLivree', DecimalType::class, ['label' => 'Nombre de conditionnements'])
            ->add('montantHt', DecimalType::class, ['label' => 'Montant total HT de la ligne (MAD)']);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => LigneAchat::class]);
    }
}
