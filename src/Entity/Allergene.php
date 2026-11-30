<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity, UniqueEntity('code')]
class Allergene
{
    use Identifie, Nomme;

    /** Tag canonique Open Food Facts => code du référentiel du restaurant. */
    public const TAXONOMIE_OFF = [
        'en:gluten' => 'Gluten', 'en:crustaceans' => 'Crustacés', 'en:eggs' => 'Œufs',
        'en:fish' => 'Poisson', 'en:peanuts' => 'Arachides', 'en:soybeans' => 'Soja',
        'en:milk' => 'Lait', 'en:nuts' => 'Fruits à coque', 'en:celery' => 'Céleri',
        'en:mustard' => 'Moutarde', 'en:sesame-seeds' => 'Sésame',
        'en:sulphur-dioxide-and-sulphites' => 'Sulfites', 'en:lupin' => 'Lupin', 'en:molluscs' => 'Mollusques',
        'en:red-caviar' => 'Caviar rouge', 'en:orange' => 'Orange', 'en:kiwi' => 'Kiwi',
        'en:banana' => 'Banane', 'en:peach' => 'Pêche', 'en:apple' => 'Pomme', 'en:beef' => 'Bœuf',
        'en:pork' => 'Porc', 'en:chicken' => 'Poulet', 'en:yamaimo' => 'Igname du Japon',
        'en:gelatin' => 'Gélatine', 'en:matsutake' => 'Matsutaké',
    ];

    #[ORM\Column(length: 30, unique: true), Assert\NotBlank, Assert\Length(max: 30)]
    public string $code = '';
}
