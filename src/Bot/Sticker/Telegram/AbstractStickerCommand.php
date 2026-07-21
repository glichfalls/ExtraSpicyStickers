<?php

namespace App\Bot\Sticker\Telegram;

use App\Bot\Sticker\StickerModule;
use App\Core\Telegram\BotCommand;

/**
 * Base for every sticker-bot command. The BOT constant binds all subclasses to
 * the sticker bot's registry (read by BotCommandPass); declaring it once here
 * means individual commands can't forget their bot scoping.
 */
abstract class AbstractStickerCommand extends BotCommand
{
    public const BOT = StickerModule::NAME;
}
