<?php

namespace App\Entity;

use App\Repository\InscriptionNewsRepository;
use Doctrine\ORM\Mapping as ORM;

/** Inscription à la newsletter. La table garde son ancien nom (insciption_news) : seule la classe est corrigée. */
#[ORM\Entity(repositoryClass: InscriptionNewsRepository::class)]
#[ORM\Table(name: 'insciption_news')]
class InscriptionNews
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\OneToOne(cascade: ['persist', 'remove'])]
    #[ORM\JoinColumn(nullable: false)]
    private ?Profil $idProfil = null;

    #[ORM\Column(length: 255)]
    private ?string $email = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getIdProfil(): ?Profil
    {
        return $this->idProfil;
    }

    public function setIdProfil(Profil $idProfil): static
    {
        $this->idProfil = $idProfil;

        return $this;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = $email;

        return $this;
    }
}
