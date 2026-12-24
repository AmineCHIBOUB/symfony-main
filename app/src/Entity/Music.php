<?php

namespace App\Entity;

use App\Repository\MusicRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: MusicRepository::class)]
#[ORM\HasLifecycleCallbacks]
class Music
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'Le titre est obligatoire.')]
    #[Assert\Length(max: 255)]
    private ?string $name = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'Le lien est obligatoire.')]
    #[Assert\Url(message: "Ce lien n'est pas une URL valide.", requireTld: true)]
    #[Assert\Length(max: 255)]
    private ?string $url = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Length(max: 255)]
    private ?string $auteur = null;

    // Image choisie par le membre ; sans elle, la vignette YouTube est utilisée
    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Url(message: "Ce lien d'image n'est pas valide.", protocols: ['https'], requireTld: true)]
    #[Assert\Length(max: 255)]
    private ?string $cover = null;

    #[ORM\ManyToOne(inversedBy: 'musics')]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Category $category = null;

    // Utilisateur qui a ajouté le morceau
    #[ORM\ManyToOne(inversedBy: 'musics')]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?User $owner = null;

    /**
     * @var Collection<int, User>
     */
    #[ORM\ManyToMany(targetEntity: User::class, mappedBy: 'favorites', fetch: 'EXTRA_LAZY')]
    private Collection $favoredBy;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $updatedAt = null;

    public function __construct()
    {
        $this->favoredBy = new ArrayCollection();
    }

    #[ORM\PrePersist]
    public function initDates(): void
    {
        $this->createdAt ??= new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
    }

    #[ORM\PreUpdate]
    public function touch(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function __toString(): string
    {
        return trim($this->name.($this->auteur ? ' - '.$this->auteur : ''));
    }

    /**
     * Identifiant de la vidéo si le lien est un lien YouTube, sinon null.
     * Gère youtube.com/watch?v=, youtu.be/, /embed/ et /shorts/.
     */
    public function getYoutubeId(): ?string
    {
        if (null === $this->url) {
            return null;
        }

        $pattern = '~(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/)|youtu\.be/)([A-Za-z0-9_-]{11})~';

        return preg_match($pattern, $this->url, $m) ? $m[1] : null;
    }

    public function getThumbnailUrl(): ?string
    {
        $id = $this->getYoutubeId();

        return $id ? sprintf('https://i.ytimg.com/vi/%s/hqdefault.jpg', $id) : null;
    }

    /**
     * Lien direct vers un fichier son, lu par le navigateur lui-même.
     */
    public function getAudioUrl(): ?string
    {
        $path = strtolower((string) parse_url((string) $this->url, PHP_URL_PATH));

        return preg_match('~\.(mp3|ogg|m4a|wav)$~', $path) ? $this->url : null;
    }

    public function isPlayable(): bool
    {
        return $this->getYoutubeId() || $this->getAudioUrl();
    }

    /**
     * Image du morceau : celle du membre, sinon la vignette YouTube, sinon la photo de la catégorie.
     */
    public function getImage(int $size = 400): ?string
    {
        return Photo::resize($this->cover, $size) ?? $this->getThumbnailUrl() ?? $this->category?->getImage($size);
    }

    /**
     * Ce dont le lecteur a besoin, transmis au JavaScript par les pages.
     *
     * @return array<string, int|string|null>
     */
    public function forPlayer(): array
    {
        return [
            'id' => $this->id,
            'titre' => $this->name,
            'artiste' => $this->auteur ?? '',
            'image' => $this->getImage(160),
            'youtube' => $this->getYoutubeId(),
            'audio' => $this->getAudioUrl(),
        ];
    }

    public function getCover(): ?string
    {
        return $this->cover;
    }

    public function setCover(?string $cover): static
    {
        $this->cover = $cover;

        return $this;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(?string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getUrl(): ?string
    {
        return $this->url;
    }

    public function setUrl(?string $url): static
    {
        $this->url = $url;

        return $this;
    }

    public function getAuteur(): ?string
    {
        return $this->auteur;
    }

    public function setAuteur(?string $auteur): static
    {
        $this->auteur = $auteur;

        return $this;
    }

    public function getCategory(): ?Category
    {
        return $this->category;
    }

    public function setCategory(?Category $category): static
    {
        $this->category = $category;

        return $this;
    }

    public function getOwner(): ?User
    {
        return $this->owner;
    }

    public function setOwner(?User $owner): static
    {
        $this->owner = $owner;

        return $this;
    }

    /**
     * @return Collection<int, User>
     */
    public function getFavoredBy(): Collection
    {
        return $this->favoredBy;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }
}
