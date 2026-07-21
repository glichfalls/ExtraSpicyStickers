<?php

namespace App\Bot\Sticker;

/**
 * Module identity for the sticker bot. NAME is the URL segment (/webhook/sticker),
 * the discriminating `bot` value on users, and the key that matches a DB Bot row.
 */
final class StickerModule
{
    public const NAME = 'sticker';
}
