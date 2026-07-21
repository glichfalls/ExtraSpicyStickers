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
use Telegram\Bot\Objects\Update;

class StickerCommand extends AbstractStickerCommand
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
        $text = $update->getMessage()->get('text');

        if (!is_string($text)) {
            return false;
        }

        return (bool) preg_match('/^\/sticker(@\w+)?(\s|$)/', $text);
    }

    public function handle(BotContext $ctx): void
    {
        $message = $ctx->message();
        if (null === $message) {
            return;
        }

        $text = trim(preg_replace('/^\/sticker(@\w+)?\s*/', '', (string) $message->get('text')));

        if ('styles' === $text || '--help' === $text) {
            $this->reply($ctx, "Available styles:\n\n".ParsedInput::styleList()."\n\nUsage: /sticker 🐱 happy cat --pixel");

            return;
        }

        $input = ParsedInput::fromText($text, self::DEFAULT_EMOJI);

        if (empty($input->description)) {
            $this->reply($ctx, "Please provide a description.\n\nExample: /sticker 🐱 happy orange cat\nWith style: /sticker 🐱 happy cat --pixel\n\nType /sticker styles to see all styles.");

            return;
        }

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

            $styleName = 'default' !== $input->style ? ' ('.OpenAiImageService::STYLES[$input->style]['name'].')' : '';
            $this->reply($ctx, "Generating your sticker$styleName...");

            $imageData = $this->openAiImageService->generateImage($input->description, $input->style);
            $pngData = $this->stickerService->convertToPng($imageData);
            $sticker = $this->stickerService->addSticker($ctx->api, $pack, $pngData, $input->emoji, $input->description);

            $this->replySticker($ctx, $sticker->getFileId());
        } catch (\Throwable $e) {
            $this->logger->error('Failed to generate sticker', [
                'error' => $e->getMessage(),
                'exception' => $e,
                'chat_id' => $message->get('chat')->get('id'),
                'text' => $text,
            ]);

            $this->reply($ctx, "Something went wrong: {$e->getMessage()}");
        }
    }
}
