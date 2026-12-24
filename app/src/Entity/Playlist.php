<?php

namespace App\Entity;

use App\Repository\PlaylistRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: PlaylistRepository::class)]
#[ORM\HasLifecycleCallbacks]
class Playlist
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank(message: 'Donnez un nom à la playlist.')]
    #[Assert\Length(max: 100)]
    private ?string $name = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Length(max: 255)]
    private ?string $description = null;

    // Une playlist publique est visible par tous les visiteurs
    #[ORM\Column]
    private bool $isPublic = false;

    #[ORM\ManyToOne(inversedBy: 'playlists')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?User $owner = null;

    /**
     * @var Collection<int, Music>
     */
    #[ORM\ManyToMany(targetEntity: Music::class)]
    #[ORM\JoinTable(name: 'playlist_music')]
    private Collection $musics;

    /**
     * Identifiants des morceaux dans l'ordre choisi. Un morceau absent de cette liste passe à la fin.
     *
     * @var list<int>|null
     */
    #[ORM\Column(nullable: true)]
    private ?array $positions = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    public function __construct()
    {
        $this->musics = new ArrayCollection();
    }

    #[ORM\PrePersist]
    public function initCreatedAt(): void
    {
        $this->createdAt ??= new \DateTimeImmutable();
    }

    public function __toString(): string
    {
        return (string) $this->name;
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

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function isPublic(): bool
    {
        return $this->isPublic;
    }

    public function setIsPublic(bool $isPublic): static
    {
        $this->isPublic = $isPublic;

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
     * @return Collection<int, Music>
     */
    public function getMusics(): Collection
    {
        return $this->musics;
    }

    /**
     * @return list<Music>
     */
    public function getOrderedMusics(): array
    {
        $rang = array_flip($this->positions ?? []);
        $musics = $this->musics->getValues();
        usort($musics, fn (Music $a, Music $b) => ($rang[$a->getId()] ?? PHP_INT_MAX) <=> ($rang[$b->getId()] ?? PHP_INT_MAX));

        return $musics;
    }

    /**
     * @param array<mixed> $ids les identifiants inconnus sont ignorés
     */
    public function setOrder(array $ids): static
    {
        $connus = $this->musics->map(fn (Music $m) => $m->getId())->getValues();
        $this->positions = array_values(array_unique(array_intersect(array_map('intval', array_filter($ids, 'is_scalar')), $connus)));

        return $this;
    }

    public function hasMusic(Music $music): bool
    {
        return $this->musics->contains($music);
    }

    public function addMusic(Music $music): static
    {
        if (!$this->musics->contains($music)) {
            $this->musics->add($music);
        }

        return $this;
    }

    public function removeMusic(Music $music): static
    {
        $this->musics->removeElement($music);

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }
}
