<?php

namespace App\Bot\Sticker\Telegram;

use App\Core\Telegram\BotContext;
use Telegram\Bot\Objects\Update;

class StartCommand extends AbstractStickerCommand
{
    public function isApplicable(Update $update): bool
    {
        $text = $update->getMessage()->get('text');

        return is_string($text) && (bool) preg_match('/^\/start(@\w+)?(\s|$)/', $text);
    }

    public function handle(BotContext $ctx): void
    {
        $this->reply($ctx, "Use /sticker to generate AI stickers!\n\nExample: /sticker 🐱 happy orange cat\nWith style: /sticker 🐱 cat --pixel\n\nSend a photo with /remix as caption to turn it into a sticker!\n\nUse /pack to manage your sticker packs (create new ones, rename, switch).\n\nhttps://sticker-bot.srv1.netlabs.dev");
    }
}
