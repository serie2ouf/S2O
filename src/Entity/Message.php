<?php

namespace App\Entity;

use App\Repository\MessageRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: MessageRepository::class)]
#[ORM\Index(name: 'IDX_MESSAGE_NON_LUS', columns: ['id_profil_envoyer_id', 'lu'])]
class Message
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'messagesEnvoyes')]
    private ?Profil $idProfil = null;

    #[ORM\ManyToOne(inversedBy: 'messagesRecus')]
    private ?Profil $idProfilEnvoyer = null;

    /** La colonne garde son ancien nom (contenue_message) : seule la propriété PHP est corrigée. */
    #[ORM\Column(name: 'contenue_message', length: 255)]
    private ?string $contenuMessage = null;

    /** Date ET heure d'envoi (avant : date seule, impossible de trier les messages d'une même journée). */
    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    private ?\DateTime $dateMessage = null;

    /** Lu par le destinataire ? Sert à la pastille « nouveaux messages » du menu. */
    #[ORM\Column(options: ['default' => false])]
    private bool $lu = false;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getIdProfil(): ?Profil
    {
        return $this->idProfil;
    }

    public function setIdProfil(?Profil $idProfil): static
    {
        $this->idProfil = $idProfil;

        return $this;
    }

    public function getIdProfilEnvoyer(): ?Profil
    {
        return $this->idProfilEnvoyer;
    }

    public function setIdProfilEnvoyer(?Profil $idProfilEnvoyer): static
    {
        $this->idProfilEnvoyer = $idProfilEnvoyer;

        return $this;
    }

    public function getContenuMessage(): ?string
    {
        return $this->contenuMessage;
    }

    public function setContenuMessage(string $contenuMessage): static
    {
        $this->contenuMessage = $contenuMessage;

        return $this;
    }

    public function getDateMessage(): ?\DateTime
    {
        return $this->dateMessage;
    }

    public function setDateMessage(\DateTime $dateMessage): static
    {
        $this->dateMessage = $dateMessage;

        return $this;
    }

    public function isLu(): bool
    {
        return $this->lu;
    }

    public function setLu(bool $lu): static
    {
        $this->lu = $lu;

        return $this;
    }
}
