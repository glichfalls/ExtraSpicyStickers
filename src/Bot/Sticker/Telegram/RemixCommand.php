<?php

namespace App\Bot\Sticker\Telegram;

use App\Bot\Sticker\Repository\StickerUserRepository;
use App\Bot\Sticker\Service\OpenAiImageService;
use App\Bot\Sticker\Service\StickerGuard;
use App\Bot\Sticker\Service\StickerService;
use App\Bot\Sticker\Telegram\Dto\ParsedInput;
use App\Core\Service\UserGuard;
use App\Core\Telegram\BotContext;
use Psr\Log\LoggerInterface;
use Telegram\Bot\Api;
use Telegram\Bot\Objects\Update;

class RemixCommand extends AbstractStickerCommand
{
    private const string DEFAULT_EMOJI = "\u{1F3A8}";

    public function __construct(
        private readonly OpenAiImageService $openAiImageService,
        private readonly StickerService $stickerService,
        private readonly UserGuard $userGuard,
        private readonly StickerGuard $stickerGuard,
        private readonly StickerUserRepository $userRepository,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function isApplicable(Update $update): bool
    {
        $message = $update->getMessage();
        if ($message->isEmpty()) {
            return false;
        }

        // Photo with /remix caption
        $caption = (string) ($message->get('caption') ?? '');
        if ($message->get('photo') && preg_match('/^\/remix(@\w+)?(\s|$)/', $caption)) {
            return true;
        }

        // /remix as reply to a photo
        $text = (string) ($message->get('text') ?? '');

        return (bool) preg_match('/^\/remix(@\w+)?(\s|$)/', $text);
    }

    public function handle(BotContext $ctx): void
    {
        $message = $ctx->message();
        if (null === $message) {
            return;
        }

        // Determine photo and prompt source
        $photos = $message->get('photo');
        $promptText = '';

        if ($photos) {
            // Photo sent with /remix caption
            $promptText = trim(preg_replace('/^\/remix(@\w+)?\s*/', '', (string) ($message->get('caption') ?? '')));
        } else {
            // /remix as text — check if replying to a photo
            $promptText = trim(preg_replace('/^\/remix(@\w+)?\s*/', '', (string) ($message->get('text') ?? '')));
            $replyTo = $message->get('reply_to_message');

            if ($replyTo && $replyTo->get('photo')) {
                $photos = $replyTo->get('photo');
            }
        }

        if (!$photos) {
            $this->reply($ctx, "Send a photo with /remix as caption, or reply to a photo with /remix.\n\nExamples:\n• Send photo with caption: /remix make it cartoon\n• Reply to a photo: /remix pixel art style --pixel");

            return;
        }

        $input = ParsedInput::fromText($promptText ?: 'sticker version', self::DEFAULT_EMOJI);

        try {
            $user = $this->userGuard->resolveUser($this->userRepository, $ctx);
            if (null === $user) {
                return;
            }

            if (!$this->stickerGuard->checkDailyLimit($ctx, $user)) {
                return;
            }

            $pack = $this->stickerGuard->resolvePack($ctx, $user);
            if (null === $pack) {
                return;
            }

            // Get the largest photo. Telegram sends photos smallest-to-largest;
            // the SDK exposes them as a Collection of PhotoSize objects.
            $photoList = is_array($photos) ? $photos : $photos->all();
            $photo = end($photoList);
            $fileId = is_array($photo) ? $photo['file_id'] : $photo->get('file_id');

            $styleName = 'default' !== $input->style ? ' ('.OpenAiImageService::STYLES[$input->style]['name'].')' : '';
            $this->reply($ctx, "Remixing your photo into a sticker$styleName...");

            $photoData = $this->downloadFile($ctx->api, $fileId);

            $imageData = $this->openAiImageService->remixImage($photoData, $input->description, $input->style);
            $pngData = $this->stickerService->convertToPng($imageData);
            $sticker = $this->stickerService->addSticker($ctx->api, $pack, $pngData, $input->emoji, 'remix: '.$input->description);

            $this->replySticker($ctx, $sticker->getFileId());
        } catch (\Throwable $e) {
            $this->logger->error('Failed to remix sticker', [
                'error' => $e->getMessage(),
                'exception' => $e,
                'chat_id' => $message->get('chat')->get('id'),
            ]);

            $this->reply($ctx, "Something went wrong: {$e->getMessage()}");
        }
    }

    /**
     * The SDK's downloadFile writes to a path; we need the raw bytes for OpenAI.
     */
    private function downloadFile(Api $api, string $fileId): string
    {
        $path = sys_get_temp_dir().'/remix_'.uniqid().'.jpg';

        try {
            $api->downloadFile($fileId, $path);

            return (string) file_get_contents($path);
        } finally {
            @unlink($path);
        }
    }
}
