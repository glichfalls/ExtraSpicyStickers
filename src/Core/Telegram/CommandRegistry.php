<?php

namespace App\Core\Telegram;

/**
 * Holds the command list for each bot, populated at compile time by
 * BotCommandPass from services tagged `app.bot_command` (bucketed by their
 * `bot` tag attribute). A command only ever appears in its own bot's bucket.
 */
class CommandRegistry
{
    /** @var array<string, list<BotCommand>> */
    private array $commands = [];

    public function register(string $bot, BotCommand $command): void
    {
        $this->commands[$bot][] = $command;
    }

    /** @return list<BotCommand> */
    public function forBot(string $bot): array
    {
        return $this->commands[$bot] ?? [];
    }
}
