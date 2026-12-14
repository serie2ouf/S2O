<?php

namespace App\Entity;

use App\Repository\FavoriRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Favori d'un profil : UNE série, saison, épisode, chapitre, UN personnage ou UNE musique.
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
#[ORM\UniqueConstraint(name: 'UNIQ_FAVORI_SERIE', columns: ['profil_id', 'serie_id'])]
#[ORM\UniqueConstraint(name: 'UNIQ_FAVORI_SAISON', columns: ['profil_id', 'saison_id'])]
#[ORM\UniqueConstraint(name: 'UNIQ_FAVORI_CHAPITRE', columns: ['profil_id', 'chapitre_id'])]
class Favori
{
    public const MAX_PAR_TYPE = 3;

    /** Type => classe de l'entité mise en favori (le type est aussi le nom de la propriété). */
    public const TYPES = [
        'serie' => Serie::class,
        'saison' => Saison::class,
        'episode' => Episode::class,
        'chapitre' => Chapitre::class,
        'personnage' => Personnage::class,
        'musique' => Musique::class,
    ];

    public const LIBELLES = [
        'serie' => 'séries',
        'saison' => 'saisons',
        'episode' => 'épisodes',
        'chapitre' => 'chapitres',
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
    private ?Serie $serie = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'CASCADE')]
    private ?Saison $saison = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'CASCADE')]
    private ?Episode $episode = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'CASCADE')]
    private ?Chapitre $chapitre = null;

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

    public function getSerie(): ?Serie
    {
        return $this->serie;
    }

    public function setSerie(?Serie $serie): static
    {
        $this->serie = $serie;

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

    public function getChapitre(): ?Chapitre
    {
        return $this->chapitre;
    }

    public function setChapitre(?Chapitre $chapitre): static
    {
        $this->chapitre = $chapitre;

        return $this;
    }

    /** Type de ce favori ('serie', 'saison', 'episode', 'chapitre', 'personnage' ou 'musique'). */
    public function getType(): string
    {
        foreach (array_keys(self::TYPES) as $type) {
            if (null !== $this->$type) {
                return $type;
            }
        }

        return 'musique';
    }

    /** L'élément mis en favori (Serie, Saison, Episode, Chapitre, Personnage ou Musique). */
    public function getCible(): ?object
    {
        return $this->{$this->getType()};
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
