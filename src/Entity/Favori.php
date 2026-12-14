<?php

namespace App\Entity;

use App\Repository\FavoriRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Favori d'un profil : UN épisode, UN personnage ou UNE musique.
 *
 * Règles (vérifiées par FavoriService, et garanties en base par la migration) :
 *  - exactement une cible renseignée (CHECK) ;
 *  - pas deux fois la même cible pour un profil (index uniques) ;
 *  - 3 favoris maximum par type et par profil (trigger TR_favori_max_3).
 */
#[ORM\Entity(repositoryClass: FavoriRepository::class)]
#[ORM\UniqueConstraint(name: 'UNIQ_FAVORI_EPISODE', columns: ['profil_id', 'episode_id'])]
#[ORM\UniqueConstraint(name: 'UNIQ_FAVORI_PERSONNAGE', columns: ['profil_id', 'personnage_id'])]
#[ORM\UniqueConstraint(name: 'UNIQ_FAVORI_MUSIQUE', columns: ['profil_id', 'musique_id'])]
class Favori
{
    public const MAX_PAR_TYPE = 3;

    /** Type => classe de l'entité mise en favori (le type est aussi le nom de la propriété). */
    public const TYPES = [
        'episode' => Episode::class,
        'personnage' => Personnage::class,
        'musique' => Musique::class,
    ];

    public const LIBELLES = [
        'episode' => 'épisodes',
        'personnage' => 'personnages',
        'musique' => 'musiques',
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?Profil $profil = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'CASCADE')]
    private ?Episode $episode = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'CASCADE')]
    private ?Personnage $personnage = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'CASCADE')]
    private ?Musique $musique = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $dateAjout;

    public function __construct()
    {
        $this->dateAjout = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getProfil(): ?Profil
    {
        return $this->profil;
    }

    public function setProfil(Profil $profil): static
    {
        $this->profil = $profil;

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

    public function getPersonnage(): ?Personnage
    {
        return $this->personnage;
    }

    public function setPersonnage(?Personnage $personnage): static
    {
        $this->personnage = $personnage;

        return $this;
    }

    public function getMusique(): ?Musique
    {
        return $this->musique;
    }

    public function setMusique(?Musique $musique): static
    {
        $this->musique = $musique;

        return $this;
    }

    public function getDateAjout(): \DateTimeImmutable
    {
        return $this->dateAjout;
    }
}
