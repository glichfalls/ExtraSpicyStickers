<?php

namespace App\Core\Telegram;

use App\Core\Entity\Bot;
use Telegram\Bot\Api;

/**
 * Builds a per-bot Telegram API client from its DB token. Instances are
 * memoized per bot name for the lifetime of the request.
 */
class ApiFactory
{
    /** @var array<string, Api> */
    private array $cache = [];

    public function for(Bot $bot): Api
    {
        return $this->cache[$bot->getName()] ??= new Api($bot->getToken());
    }
}
