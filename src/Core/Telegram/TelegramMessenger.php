<?php

namespace App\Core\Telegram;

use Telegram\Bot\Api;
use Telegram\Bot\Objects\Message;

/**
 * Stateless helper for sending messages. The per-bot API client is passed on
 * every call (never captured at construction) so the same service can serve
 * any bot without leaking one bot's credentials into another's replies.
 */
class TelegramMessenger
{
    public function reply(Api $api, Message $message, string $text): void
    {
        $params = [
            'chat_id' => $message->get('chat')->get('id'),
            'text' => $text,
            'reply_parameters' => json_encode([
                'message_id' => $message->get('message_id'),
                'allow_sending_without_reply' => true,
            ]),
        ];

        $this->addThreadId($params, $message);

        $api->sendMessage($params);
    }

    public function replySticker(Api $api, Message $message, string $fileId): void
    {
        $params = [
            'chat_id' => $message->get('chat')->get('id'),
            'sticker' => $fileId,
            'reply_parameters' => json_encode([
                'message_id' => $message->get('message_id'),
                'allow_sending_without_reply' => true,
            ]),
        ];

        $this->addThreadId($params, $message);

        $api->sendSticker($params);
    }

    public function send(Api $api, int $chatId, string $text, ?int $threadId = null): void
    {
        $params = [
            'chat_id' => $chatId,
            'text' => $text,
        ];

        if (null !== $threadId) {
            $params['message_thread_id'] = $threadId;
        }

        $api->sendMessage($params);
    }

    /** @param array<string, mixed> $params */
    private function addThreadId(array &$params, Message $message): void
    {
        $threadId = $message->get('message_thread_id');
        if (null !== $threadId) {
            $params['message_thread_id'] = $threadId;
        }
    }
}
