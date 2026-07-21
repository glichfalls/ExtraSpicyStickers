<?php

namespace App\Core\Service;

use App\Core\Entity\BotUser;
use App\Core\Repository\BotUserRepository;
use App\Core\Telegram\BotContext;
use App\Core\Telegram\TelegramMessenger;

/**
 * Bot-agnostic user resolution + ban gate. The module passes its own repository
 * and the bot name flows in via the BotContext, so the guard never needs to
 * know which bot it is serving.
 */
class UserGuard
{
    public function __construct(
        private readonly TelegramMessenger $messenger,
    ) {
    }

    /**
     * @template T of BotUser
     *
     * @param BotUserRepository<T> $repository
     *
     * @return T|null
     */
    public function resolveUser(BotUserRepository $repository, BotContext $ctx): ?BotUser
    {
        $message = $ctx->message();
        if (null === $message) {
            return null;
        }

        $from = $message->get('from');

        $user = $repository->findOrCreateByTelegramData(
            $ctx->botName,
            (int) $from->get('id'),
            (string) $from->get('first_name'),
            $from->get('username'),
        );

        if ($user->isBanned()) {
            $this->messenger->reply($ctx->api, $message, 'Your account has been suspended.');

            return null;
        }

        return $user;
    }
}
