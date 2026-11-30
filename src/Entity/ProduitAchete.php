<?php

declare(strict_types=1);

namespace App\Entity;

use App\Domain\Decimal;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity, UniqueEntity('ean')]
class ProduitAchete
{
    use Identifie, Nomme;

    #[ORM\ManyToOne, ORM\JoinColumn(nullable: false), Assert\NotNull]
    public ?Ingredient $ingredient = null;

    #[ORM\Column(length: 13, unique: true, nullable: true)]
    #[Assert\Regex('/^(?:\d{8}|\d{13})$/D')]
    public ?string $ean = null;

    #[ORM\Column(type: 'decimal', precision: 18, scale: 6)]
    #[Assert\Regex(Decimal::MATIERE), Assert\Positive]
    public string $contenu = '1';

    #[ORM\Column]
    public bool $utilisable = true;

    #[ORM\Column(length: 16), Assert\Choice(choices: ['A_VERIFIER', 'CONFLIT', 'VERIFIE'])]
    public string $etatAllergenes = 'A_VERIFIER';

    #[ORM\Column(length: 200, nullable: true), Assert\Length(max: 200)]
    public ?string $sourceAllergenes = null;

    #[ORM\Column(nullable: true)]
    public ?\DateTimeImmutable $synchroniseLe = null;

    #[ORM\Column(nullable: true)]
    public ?\DateTimeImmutable $verifieLe = null;

    #[ORM\ManyToOne]
    public ?Utilisateur $validateur = null;

    /** @var array{ean: ?string, etat: string, mentions: array<string, string>, inconnus: list<string>}|null */
    #[ORM\Column(type: 'json', nullable: true)]
    public ?array $releveOff = null;

    #[ORM\Column(options: ['default' => 0])]
    public int $revisionAllergenes = 0;

    #[Assert\IsTrue(message: 'La clé de contrôle du code EAN est incorrecte.')]
    public function isEanValide(): bool
    {
        return $this->ean === null || self::codeBarresValide($this->ean);
    }

    public static function codeBarresValide(string $ean): bool
    {
        if (!preg_match('/^(?:[0-9]{8}|[0-9]{13})$/D', $ean)) {
            return false;
        }
        $somme = 0;
        foreach (str_split(strrev($ean)) as $position => $chiffre) {
            $somme += (int) $chiffre * ($position % 2 === 0 ? 1 : 3);
        }

        return $somme % 10 === 0;
    }
}
