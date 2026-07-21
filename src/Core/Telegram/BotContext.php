<?php

namespace App\Core\Telegram;

use Telegram\Bot\Api;
use Telegram\Bot\Objects\Message;
use Telegram\Bot\Objects\Update;

/**
 * Immutable per-update context handed to a command's handle(). Carries the
 * correct per-bot API client, the incoming update, and the bot name so
 * downstream services (guards, repositories) can scope to the right bot.
 */
final readonly class BotContext
{
    public function __construct(
        public Api $api,
        public Update $update,
        public string $botName,
        public string $botUsername,
    ) {
    }

    public function message(): ?Message
    {
        $message = $this->update->getMessage();

        if ($message->isEmpty()) {
            return null;
        }

        /** @var Message $message */
        return $message;
    }
}
