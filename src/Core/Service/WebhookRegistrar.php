<?php

namespace App\Core\Service;

use App\Core\Entity\Bot;
use App\Core\Telegram\ApiFactory;

/**
 * Registers/inspects/deletes a bot's Telegram webhook. Shared by the console
 * commands and the admin UI so the URL + secret logic lives in one place.
 */
class WebhookRegistrar
{
    public function __construct(
        private readonly ApiFactory $apiFactory,
        private readonly string $baseUrl,
    ) {
    }

    public function webhookUrl(Bot $bot, ?string $baseUrl = null): string
    {
        return sprintf('%s/webhook/%s', rtrim($baseUrl ?: $this->baseUrl, '/'), $bot->getName());
    }

    public function register(Bot $bot, ?string $baseUrl = null): string
    {
        $url = $this->webhookUrl($bot, $baseUrl);
        $this->apiFactory->for($bot)->setWebhook(['url' => $url, 'secret_token' => $bot->getWebhookSecret()]);

        return $url;
    }

    public function delete(Bot $bot): void
    {
        $this->apiFactory->for($bot)->deleteWebhook();
    }

    /** @return array<string, mixed> */
    public function info(Bot $bot): array
    {
        return $this->apiFactory->for($bot)->post('getWebhookInfo')->getResult();
    }
}
