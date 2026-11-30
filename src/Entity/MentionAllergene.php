<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity, ORM\UniqueConstraint(fields: ['produit', 'allergene']), UniqueEntity(['produit', 'allergene'])]
class MentionAllergene
{
    use Identifie;

    public const TYPES = ['CONTIENT', 'TRACE'];

    #[ORM\ManyToOne, ORM\JoinColumn(nullable: false), Assert\NotNull]
    public ?ProduitAchete $produit = null;

    #[ORM\ManyToOne, ORM\JoinColumn(nullable: false), Assert\NotNull]
    public ?Allergene $allergene = null;

    #[ORM\Column(length: 12), Assert\Choice(choices: self::TYPES)]
    public string $mention = 'CONTIENT';

    /** Dernière lecture de l’étiquette ; une synchronisation ne modifie jamais cette colonne. */
    #[ORM\Column(length: 12, nullable: true), Assert\Choice(choices: self::TYPES)]
    public ?string $mentionVerifiee = null;

    public static function plusForte(?string $connue, string $nouvelle): string
    {
        return $connue === 'CONTIENT' ? $connue : $nouvelle;
    }
}
