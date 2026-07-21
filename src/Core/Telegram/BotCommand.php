<?php

namespace App\Core\Telegram;

use Symfony\Contracts\Service\Attribute\Required;
use Telegram\Bot\Objects\Update;

/**
 * Base class for every bot command. The dispatcher calls isApplicable() to
 * match an incoming update, then handle() with a BotContext carrying the
 * correct per-bot API client. Modules tag concrete commands to a bot via an
 * abstract subclass carrying #[AutoconfigureTag('app.bot_command', ['bot' => ...])].
 */
abstract class BotCommand
{
    protected TelegramMessenger $messenger;

    #[Required]
    public function setMessenger(TelegramMessenger $messenger): void
    {
        $this->messenger = $messenger;
    }

    abstract public function isApplicable(Update $update): bool;

    abstract public function handle(BotContext $ctx): void;

    protected function reply(BotContext $ctx, string $text): void
    {
        if ($message = $ctx->message()) {
            $this->messenger->reply($ctx->api, $message, $text);
        }
    }

    protected function replySticker(BotContext $ctx, string $fileId): void
    {
        if ($message = $ctx->message()) {
            $this->messenger->replySticker($ctx->api, $message, $fileId);
        }
    }
}
