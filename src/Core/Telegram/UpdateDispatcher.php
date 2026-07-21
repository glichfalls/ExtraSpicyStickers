<?php

namespace App\Core\Telegram;

use Psr\Log\LoggerInterface;

/**
 * Routes an incoming update to the first applicable command registered for the
 * bot. Commands keep their own isApplicable() matchers (regex on the message
 * text/caption), so no /command-name magic is needed.
 */
class UpdateDispatcher
{
    public function __construct(
        private readonly CommandRegistry $registry,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function dispatch(BotContext $ctx): void
    {
        foreach ($this->registry->forBot($ctx->botName) as $command) {
            if (!$command->isApplicable($ctx->update)) {
                continue;
            }

            try {
                $command->handle($ctx);
            } catch (\Throwable $e) {
                $this->logger->error('Bot command failed', [
                    'bot' => $ctx->botName,
                    'command' => $command::class,
                    'error' => $e->getMessage(),
                    'exception' => $e,
                ]);
            }

            return;
        }
    }
}
