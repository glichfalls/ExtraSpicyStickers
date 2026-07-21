<?php

namespace App\Bot\Sticker\Telegram;

use App\Bot\Sticker\Entity\StickerUser;
use App\Bot\Sticker\Repository\StickerPackRepository;
use App\Bot\Sticker\Repository\StickerUserRepository;
use App\Bot\Sticker\Service\StickerService;
use App\Core\Service\UserGuard;
use App\Core\Telegram\BotContext;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Telegram\Bot\Objects\Update;

class PackCommand extends AbstractStickerCommand
{
    public function __construct(
        private readonly StickerPackRepository $stickerPackRepository,
        private readonly StickerService $stickerService,
        private readonly EntityManagerInterface $entityManager,
        private readonly UserGuard $userGuard,
        private readonly StickerUserRepository $userRepository,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function isApplicable(Update $update): bool
    {
        $text = $update->getMessage()->get('text');

        if (!is_string($text)) {
            return false;
        }

        return (bool) preg_match('/^\/pack(@\w+)?(\s|$)/', $text);
    }

    public function handle(BotContext $ctx): void
    {
        $message = $ctx->message();
        if (null === $message) {
            return;
        }

        $text = trim(preg_replace('/^\/pack(@\w+)?\s*/', '', (string) $message->get('text')));

        try {
            $user = $this->userGuard->resolveUser($this->userRepository, $ctx);
            if (null === $user) {
                return;
            }

            if ('' === $text || 'info' === $text) {
                $this->handleInfo($ctx, $user);
            } elseif ('list' === $text) {
                $this->handleList($ctx, $user);
            } elseif (preg_match('/^new\s+(.+)$/i', $text, $matches)) {
                $this->handleNew($ctx, $user, trim($matches[1]));
            } elseif (preg_match('/^rename\s+(.+)$/i', $text, $matches)) {
                $this->handleRename($ctx, $user, trim($matches[1]));
            } elseif (preg_match('/^switch\s+(\d+)$/i', $text, $matches)) {
                $this->handleSwitch($ctx, $user, (int) $matches[1]);
            } else {
                $this->reply($ctx,
                    "Usage:\n".
                    "/pack — show current pack info\n".
                    "/pack list — list all your packs\n".
                    "/pack new <title> — create a new pack\n".
                    "/pack rename <title> — rename current pack\n".
                    '/pack switch <number> — switch to a pack by number'
                );
            }
        } catch (\Throwable $e) {
            $this->logger->error('Pack command failed', [
                'error' => $e->getMessage(),
                'exception' => $e,
                'chat_id' => $message->get('chat')->get('id'),
            ]);

            $this->reply($ctx, "Something went wrong: {$e->getMessage()}");
        }
    }

    private function handleInfo(BotContext $ctx, StickerUser $user): void
    {
        $packs = $this->stickerPackRepository->findAllByUser($user);

        if (empty($packs)) {
            $this->reply($ctx, "You don't have any sticker packs yet. Use /sticker to create your first one, or /pack new <title> to create one with a custom name.");

            return;
        }

        $activePack = $user->getActiveStickerPack() ?? $packs[0];
        $packCount = count($packs);

        $text = "📦 Active pack: {$activePack->getTitle()}\n";
        $text .= "🔗 t.me/addstickers/{$activePack->getName()}\n";
        $text .= "📁 You have {$packCount} pack(s) total\n\n";
        $text .= 'Use /pack list to see all packs.';

        $this->reply($ctx, $text);
    }

    private function handleList(BotContext $ctx, StickerUser $user): void
    {
        $packs = $this->stickerPackRepository->findAllByUser($user);

        if (empty($packs)) {
            $this->reply($ctx, "You don't have any sticker packs yet. Use /pack new <title> to create one.");

            return;
        }

        $activePack = $user->getActiveStickerPack();
        $lines = ["Your sticker packs:\n"];

        foreach ($packs as $i => $pack) {
            $num = $i + 1;
            $active = (null !== $activePack && $pack->getId() === $activePack->getId()) ? ' ✅' : '';
            $lines[] = "{$num}. {$pack->getTitle()}{$active}";
        }

        $lines[] = "\nUse /pack switch <number> to change active pack.";

        $this->reply($ctx, implode("\n", $lines));
    }

    private function handleNew(BotContext $ctx, StickerUser $user, string $title): void
    {
        if (mb_strlen($title) > 64) {
            $this->reply($ctx, 'Pack title must be 64 characters or less.');

            return;
        }

        try {
            $pack = $this->stickerService->createPack($ctx->api, $user, $title, $ctx->botUsername);
        } catch (\Exception $e) {
            if (str_contains($e->getMessage(), 'PEER_ID_INVALID')) {
                $this->reply($ctx, "Please start a private chat with @{$ctx->botUsername} first, then try again.");

                return;
            }
            throw $e;
        }

        $this->reply($ctx,
            "✅ Created new pack: {$title}\n".
            "🔗 t.me/addstickers/{$pack->getName()}\n\n".
            'This is now your active pack. New stickers will be added here.'
        );
    }

    private function handleRename(BotContext $ctx, StickerUser $user, string $newTitle): void
    {
        if (mb_strlen($newTitle) > 64) {
            $this->reply($ctx, 'Pack title must be 64 characters or less.');

            return;
        }

        $activePack = $user->getActiveStickerPack();
        if (null === $activePack) {
            $packs = $this->stickerPackRepository->findAllByUser($user);
            if (empty($packs)) {
                $this->reply($ctx, "You don't have any sticker packs yet.");

                return;
            }
            $activePack = $packs[0];
        }

        $this->stickerService->renamePack($ctx->api, $activePack, $newTitle);

        $this->reply($ctx, "✅ Renamed pack to: {$newTitle}");
    }

    private function handleSwitch(BotContext $ctx, StickerUser $user, int $number): void
    {
        $packs = $this->stickerPackRepository->findAllByUser($user);

        if ($number < 1 || $number > count($packs)) {
            $this->reply($ctx, 'Invalid pack number. Use /pack list to see your packs.');

            return;
        }

        $pack = $packs[$number - 1];
        $user->setActiveStickerPack($pack);
        $this->entityManager->flush();

        $this->reply($ctx,
            "✅ Switched to: {$pack->getTitle()}\n".
            "🔗 t.me/addstickers/{$pack->getName()}\n\n".
            'New stickers will be added to this pack.'
        );
    }
}
