<?php

declare(strict_types=1);

namespace App\Allergenes;

use App\Entity\MentionAllergene;

final class BilanAllergenes
{
    /** @var array<string, string> Libellé => mention la plus forte rencontrée. */
    private array $mentions = [];

    public function __construct(public bool $aConfirmer = false)
    {
    }

    public function ajouter(string $nom, string $mention): void
    {
        $this->mentions[$nom] = MentionAllergene::plusForte($this->mentions[$nom] ?? null, $mention);
    }

    public function reunir(self $autre): void
    {
        $this->aConfirmer = $this->aConfirmer || $autre->aConfirmer;
        foreach ($autre->mentions as $nom => $mention) {
            $this->ajouter($nom, $mention);
        }
    }

    /** @return list<string> */
    public function libelles(string $mention): array
    {
        $noms = array_keys($this->mentions, $mention, true);
        sort($noms, SORT_NATURAL | SORT_FLAG_CASE);

        return $noms;
    }
}
