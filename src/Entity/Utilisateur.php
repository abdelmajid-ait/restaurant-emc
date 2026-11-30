<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity, UniqueEntity('identifiant')]
class Utilisateur implements UserInterface, PasswordAuthenticatedUserInterface
{
    use Identifie;

    public const ROLES = ['ROLE_SERVEUR', 'ROLE_CUISINE', 'ROLE_GERANT'];

    #[ORM\Column(length: 80, unique: true), Assert\NotBlank, Assert\Length(max: 80)]
    public string $identifiant = '';

    #[ORM\Column(length: 20), Assert\Choice(self::ROLES)]
    public string $role = 'ROLE_SERVEUR';

    #[ORM\Column(length: 255)]
    private string $password = '';

    public function setPassword(string $hash): void
    {
        $this->password = $hash;
    }

    public function getPassword(): string
    {
        return $this->password;
    }

    public function getUserIdentifier(): string
    {
        return $this->identifiant;
    }

    public function getRoles(): array
    {
        return [$this->role];
    }

    #[\Deprecated]
    public function eraseCredentials(): void
    {
    }

    public function __toString(): string
    {
        return $this->identifiant;
    }
}
