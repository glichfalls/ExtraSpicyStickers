<?php

namespace App\Bot\Sticker\Service;

use App\Bot\Sticker\Entity\Sticker;
use App\Bot\Sticker\Entity\StickerPack;
use App\Bot\Sticker\Entity\StickerUser;
use App\Bot\Sticker\Repository\StickerPackRepository;
use App\Bot\Sticker\Repository\StickerRepository;
use Doctrine\ORM\EntityManagerInterface;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Telegram\Bot\Api;

/**
 * Sticker/pack operations. The per-bot API client and the bot's username are
 * passed on each call (both are per-bot data), so the service stays a shared,
 * bot-agnostic singleton.
 */
class StickerService
{
    private ImageManager $imageManager;

    public function __construct(
        private readonly StickerPackRepository $stickerPackRepository,
        private readonly StickerRepository $stickerRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly string $projectDir,
    ) {
        $this->imageManager = new ImageManager(new Driver());
    }

    public function convertToPng(string $imageData): string
    {
        $image = $this->imageManager->read($imageData);

        if ($image->width() > $image->height()) {
            $image->scale(width: 512);
        } else {
            $image->scale(height: 512);
        }

        return $image->toPng()->toString();
    }

    public function ensurePack(Api $api, StickerUser $user, string $botUsername): StickerPack
    {
        $activePack = $user->getActiveStickerPack();
        if (null !== $activePack) {
            return $activePack;
        }

        // Check if user has any existing packs (migration from old schema)
        $packs = $this->stickerPackRepository->findAllByUser($user);
        if (!empty($packs)) {
            $pack = $packs[0];
            $user->setActiveStickerPack($pack);
            $this->entityManager->flush();

            return $pack;
        }

        // Create first pack
        return $this->createPack($api, $user, sprintf("%s's AI Stickers", $user->getFirstName()), $botUsername);
    }

    public function createPack(Api $api, StickerUser $user, string $title, string $botUsername): StickerPack
    {
        $packCount = $this->stickerPackRepository->countByUser($user);
        $packName = 0 === $packCount
            ? sprintf('stickers_%d_by_%s', $user->getTelegramId(), $botUsername)
            : sprintf('stickers_%d_%d_by_%s', $user->getTelegramId(), $packCount + 1, $botUsername);

        // Check if the sticker set already exists on Telegram
        $existsOnTelegram = false;
        try {
            $api->getStickerSet(['name' => $packName]);
            $existsOnTelegram = true;
        } catch (\Throwable) {
            // Set doesn't exist, we'll create it
        }

        if (!$existsOnTelegram) {
            $api->post('createNewStickerSet', [
                ['name' => 'user_id', 'contents' => (string) $user->getTelegramId()],
                ['name' => 'name', 'contents' => $packName],
                ['name' => 'title', 'contents' => $title],
                ['name' => 'stickers', 'contents' => json_encode([[
                    'sticker' => 'attach://sticker_file',
                    'format' => 'static',
                    'emoji_list' => ["\u{1F3A8}"],
                ]])],
                ['name' => 'sticker_file', 'contents' => $this->createPlaceholderPng(), 'filename' => 'sticker.png'],
            ], true);
        }

        $pack = new StickerPack();
        $pack->setUser($user);
        $pack->setName($packName);
        $pack->setTitle($title);
        $this->stickerPackRepository->save($pack);

        $user->setActiveStickerPack($pack);
        $this->entityManager->flush();

        return $pack;
    }

    public function renamePack(Api $api, StickerPack $pack, string $newTitle): void
    {
        $api->post('setStickerSetTitle', [
            'name' => $pack->getName(),
            'title' => $newTitle,
        ]);

        $pack->setTitle($newTitle);
        $this->entityManager->flush();
    }

    public function addSticker(Api $api, StickerPack $pack, string $pngData, string $emoji, string $prompt): Sticker
    {
        $api->post('addStickerToSet', [
            ['name' => 'user_id', 'contents' => (string) $pack->getUser()->getTelegramId()],
            ['name' => 'name', 'contents' => $pack->getName()],
            ['name' => 'sticker', 'contents' => json_encode([
                'sticker' => 'attach://sticker_file',
                'format' => 'static',
                'emoji_list' => [$emoji],
            ])],
            ['name' => 'sticker_file', 'contents' => $pngData, 'filename' => 'sticker.png'],
        ], true);

        $fileId = $this->getLastStickerFileId($api, $pack);

        $sticker = new Sticker();
        $sticker->setPack($pack);
        $sticker->setFileId($fileId);
        $sticker->setEmoji($emoji);
        $sticker->setPrompt($prompt);

        $stickersDir = $this->projectDir.'/public/stickers';
        if (!is_dir($stickersDir)) {
            mkdir($stickersDir, 0775, true);
        }
        $filename = uniqid('sticker_').'.png';
        file_put_contents($stickersDir.'/'.$filename, $pngData);
        $sticker->setImagePath('stickers/'.$filename);

        $this->stickerRepository->save($sticker);

        return $sticker;
    }

    public function getLastStickerFileId(Api $api, StickerPack $pack): string
    {
        $result = $api->post('getStickerSet', ['name' => $pack->getName()])->getResult();
        $lastSticker = end($result['stickers']);

        return $lastSticker['file_id'];
    }

    private function createPlaceholderPng(): string
    {
        $image = $this->imageManager->create(512, 512)->fill('rgba(255, 255, 255, 0)');

        return $image->toPng()->toString();
    }
}
