<?php

namespace App\Bot\Sticker\Entity;

use App\Bot\Sticker\Repository\StickerUserRepository;
use App\Core\Entity\BotUser;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: StickerUserRepository::class)]
#[ORM\Table(name: '`user`')]
#[ORM\UniqueConstraint(name: 'uniq_bot_telegram_id', columns: ['bot', 'telegram_id'])]
class StickerUser extends BotUser
{
    /** @var Collection<int, StickerPack> */
    #[ORM\OneToMany(targetEntity: StickerPack::class, mappedBy: 'user')]
    private Collection $stickerPacks;

    #[ORM\ManyToOne(targetEntity: StickerPack::class)]
    #[ORM\JoinColumn(nullable: true)]
    private ?StickerPack $activeStickerPack = null;

    public function __construct()
    {
        $this->stickerPacks = new ArrayCollection();
    }

    /** @return Collection<int, StickerPack> */
    public function getStickerPacks(): Collection
    {
        return $this->stickerPacks;
    }

    public function getActiveStickerPack(): ?StickerPack
    {
        return $this->activeStickerPack;
    }

    public function setActiveStickerPack(?StickerPack $pack): static
    {
        $this->activeStickerPack = $pack;

        return $this;
    }
}
