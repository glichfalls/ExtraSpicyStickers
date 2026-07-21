<?php

namespace App\Core\Repository;

use App\Core\Entity\BotUser;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;

/**
 * Base repository for per-bot users. Every lookup is scoped by the bot name, so
 * a module can never accidentally read or create a user outside its bot.
 *
 * @template T of BotUser
 *
 * @extends ServiceEntityRepository<T>
 */
abstract class BotUserRepository extends ServiceEntityRepository
{
    /** @return T */
    abstract protected function newUser(): BotUser;

    /** @return T */
    public function findOrCreateByTelegramData(string $bot, int $telegramId, string $firstName, ?string $username = null): BotUser
    {
        $user = $this->findOneBy(['bot' => $bot, 'telegramId' => $telegramId]);

        if (null === $user) {
            $user = $this->newUser();
            $user->setBot($bot);
            $user->setTelegramId($telegramId);
        }

        $user->setUsername($username);
        $user->setFirstName($firstName);

        $this->getEntityManager()->persist($user);
        $this->getEntityManager()->flush();

        return $user;
    }
}
