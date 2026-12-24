<?php

namespace App\Entity;

use App\Repository\ListenRepository;
use Doctrine\ORM\Mapping as ORM;

/** Une écoute d'un morceau. L'utilisateur est vide pour un visiteur. */
#[ORM\Entity(repositoryClass: ListenRepository::class)]
#[ORM\Index(name: 'idx_listen_date', columns: ['listened_at'])]
class Listen
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    public function __construct(
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        private Music $music,
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(onDelete: 'CASCADE')]
        private ?User $user = null,
        #[ORM\Column]
        private \DateTimeImmutable $listenedAt = new \DateTimeImmutable(),
    ) {
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getMusic(): Music
    {
        return $this->music;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function getListenedAt(): \DateTimeImmutable
    {
        return $this->listenedAt;
    }
}
