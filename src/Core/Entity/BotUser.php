<?php

namespace App\Core\Entity;

use Doctrine\ORM\Mapping as ORM;

/**
 * Generic per-bot user. A mapped-superclass (no table of its own) so each bot
 * module owns a concrete subclass + table. The `bot` column scopes rows to
 * their owning bot; module repositories always query by it, so users of one
 * bot are never visible to another even when they share a module's table.
 */
#[ORM\MappedSuperclass]
abstract class BotUser
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 32)]
    private string $bot;

    #[ORM\Column(type: 'bigint')]
    private int $telegramId;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $username = null;

    #[ORM\Column(length: 255)]
    private string $firstName;

    #[ORM\Column(options: ['default' => 5])]
    private int $dailyLimit = 5;

    #[ORM\Column(options: ['default' => false])]
    private bool $banned = false;

    #[ORM\Column(options: ['default' => false])]
    private bool $isAdmin = false;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $password = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getBot(): string
    {
        return $this->bot;
    }

    public function setBot(string $bot): static
    {
        $this->bot = $bot;

        return $this;
    }

    public function getTelegramId(): int
    {
        return $this->telegramId;
    }

    public function setTelegramId(int $telegramId): static
    {
        $this->telegramId = $telegramId;

        return $this;
    }

    public function getUsername(): ?string
    {
        return $this->username;
    }

    public function setUsername(?string $username): static
    {
        $this->username = $username;

        return $this;
    }

    public function getFirstName(): string
    {
        return $this->firstName;
    }

    public function setFirstName(string $firstName): static
    {
        $this->firstName = $firstName;

        return $this;
    }

    public function getDailyLimit(): int
    {
        return $this->dailyLimit;
    }

    public function setDailyLimit(int $dailyLimit): static
    {
        $this->dailyLimit = $dailyLimit;

        return $this;
    }

    public function isBanned(): bool
    {
        return $this->banned;
    }

    public function setBanned(bool $banned): static
    {
        $this->banned = $banned;

        return $this;
    }

    public function isAdmin(): bool
    {
        return $this->isAdmin;
    }

    public function setIsAdmin(bool $isAdmin): static
    {
        $this->isAdmin = $isAdmin;

        return $this;
    }

    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function setPassword(?string $password): static
    {
        $this->password = $password;

        return $this;
    }
}
