<?php

namespace App\Core\Service;

use App\Core\Entity\Bot;
use App\Core\Repository\BotRepository;

/**
 * Single source of truth for "what bots exist at runtime". Bots live in the
 * database (not env), so adding one is an admin/CLI operation, not a deploy.
 * Results are memoized per-request; call refresh() after mutating bot rows.
 */
class BotProvider
{
    /** @var array<string, Bot>|null */
    private ?array $byName = null;

    public function __construct(
        private readonly BotRepository $repository,
    ) {
    }

    public function get(string $name): ?Bot
    {
        return $this->all()[$name] ?? null;
    }

    /** @return Bot[] */
    public function enabled(): array
    {
        return array_values($this->all());
    }

    public function refresh(): void
    {
        $this->byName = null;
    }

    /** @return array<string, Bot> */
    private function all(): array
    {
        if (null === $this->byName) {
            $this->byName = [];
            foreach ($this->repository->findEnabled() as $bot) {
                $this->byName[$bot->getName()] = $bot;
            }
        }

        return $this->byName;
    }
}
