<?php

namespace App\Bot\Sticker\Service;

use App\Bot\Sticker\Entity\StickerPack;
use App\Bot\Sticker\Entity\StickerUser;
use App\Bot\Sticker\Repository\StickerRepository;
use App\Core\Telegram\BotContext;
use App\Core\Telegram\TelegramMessenger;

/**
 * Sticker-specific gates: daily limit and pack resolution. Generic user
 * resolution + ban live in the bot-agnostic Core\Service\UserGuard.
 */
readonly class StickerGuard
{
    public function __construct(
        private StickerRepository $stickerRepository,
        private StickerService $stickerService,
        private TelegramMessenger $messenger,
    ) {
    }

    public function checkDailyLimit(BotContext $ctx, StickerUser $user): bool
    {
        $recentCount = $this->stickerRepository->countRecentByUser($user->getId(), new \DateTime('-24 hours'));

        if ($recentCount >= $user->getDailyLimit()) {
            $this->reply($ctx, "You've reached your daily limit of {$user->getDailyLimit()} stickers. Try again tomorrow!");

            return false;
        }

        return true;
    }

    public function resolvePack(BotContext $ctx, StickerUser $user): ?StickerPack
    {
        try {
            return $this->stickerService->ensurePack($ctx->api, $user, $ctx->botUsername);
        } catch (\Exception $e) {
            if (str_contains($e->getMessage(), 'PEER_ID_INVALID')) {
                $this->reply($ctx, "Please start a private chat with @{$ctx->botUsername} first, then try again.");

                return null;
            }
            throw $e;
        }
    }

    private function reply(BotContext $ctx, string $text): void
    {
        if ($message = $ctx->message()) {
            $this->messenger->reply($ctx->api, $message, $text);
        }
    }
}
