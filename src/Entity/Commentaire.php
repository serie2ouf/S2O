<?php

namespace App\Entity;

use App\Repository\CommentaireRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Commentaire d'un profil sur UN épisode, UN chapitre ou UNE saison.
 * Exactement une des trois cibles est renseignée (contrainte CHECK en base, voir la migration).
 * Si l'épisode, le chapitre ou la saison est supprimé, ses commentaires partent avec (ON DELETE CASCADE).
 */
#[ORM\Entity(repositoryClass: CommentaireRepository::class)]
class Commentaire
{
    /** Type de cible => classe de l'entité commentée (le type est aussi le nom de la propriété). */
    public const CIBLES = [
        'episode' => Episode::class,
        'chapitre' => Chapitre::class,
        'saison' => Saison::class,
    ];

    public const LONGUEUR_MIN = 2;
    public const LONGUEUR_MAX = 1000;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?Profil $auteur = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'CASCADE')]
    private ?Episode $episode = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'CASCADE')]
    private ?Chapitre $chapitre = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'CASCADE')]
    private ?Saison $saison = null;

    #[ORM\Column(length: self::LONGUEUR_MAX)]
    private ?string $contenu = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $dateCommentaire;

    public function __construct()
    {
        $this->dateCommentaire = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getAuteur(): ?Profil
    {
        return $this->auteur;
    }

    public function setAuteur(Profil $auteur): static
    {
        $this->auteur = $auteur;

        return $this;
    }

    public function getEpisode(): ?Episode
    {
        return $this->episode;
    }

    public function setEpisode(?Episode $episode): static
    {
        $this->episode = $episode;

        return $this;
    }

    public function getChapitre(): ?Chapitre
    {
        return $this->chapitre;
    }

    public function setChapitre(?Chapitre $chapitre): static
    {
        $this->chapitre = $chapitre;

        return $this;
    }

    public function getSaison(): ?Saison
    {
        return $this->saison;
    }

    public function setSaison(?Saison $saison): static
    {
        $this->saison = $saison;

        return $this;
    }

    public function getContenu(): ?string
    {
        return $this->contenu;
    }

    public function setContenu(string $contenu): static
    {
        $this->contenu = $contenu;

        return $this;
    }

    public function getDateCommentaire(): \DateTimeImmutable
    {
        return $this->dateCommentaire;
    }
}
