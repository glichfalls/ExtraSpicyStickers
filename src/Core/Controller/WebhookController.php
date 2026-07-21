<?php

namespace App\Core\Controller;

use App\Core\Service\BotProvider;
use App\Core\Telegram\ApiFactory;
use App\Core\Telegram\BotContext;
use App\Core\Telegram\UpdateDispatcher;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Telegram\Bot\Objects\Update;

/**
 * Single webhook endpoint for every bot: POST /webhook/{bot}. The DB Bot row is
 * the source of both existence (unknown/disabled → 404) and authentication
 * (secret header mismatch → 403), checked before any update is processed.
 */
#[AsController]
final class WebhookController
{
    public function __construct(
        private readonly BotProvider $botProvider,
        private readonly ApiFactory $apiFactory,
        private readonly UpdateDispatcher $dispatcher,
    ) {
    }

    public function handle(string $bot, Request $request): Response
    {
        $botRow = $this->botProvider->get($bot);

        if (null === $botRow) {
            throw new NotFoundHttpException(sprintf('Unknown bot "%s".', $bot));
        }

        $providedSecret = (string) $request->headers->get('X-Telegram-Bot-Api-Secret-Token', '');
        if (!hash_equals($botRow->getWebhookSecret(), $providedSecret)) {
            throw new AccessDeniedHttpException('Invalid webhook secret.');
        }

        $content = $request->getContent();
        if ('' === $content) {
            return new Response();
        }

        $data = json_decode($content, true);
        if (!is_array($data)) {
            return new Response();
        }

        $this->dispatcher->dispatch(new BotContext(
            $this->apiFactory->for($botRow),
            new Update($data),
            $bot,
            $botRow->getUsername(),
        ));

        return new Response();
    }
}
