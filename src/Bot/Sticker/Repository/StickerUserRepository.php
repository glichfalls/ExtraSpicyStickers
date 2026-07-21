<?php

namespace App\Bot\Sticker\Repository;

use App\Bot\Sticker\Entity\StickerUser;
use App\Core\Entity\BotUser;
use App\Core\Repository\BotUserRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends BotUserRepository<StickerUser>
 */
class StickerUserRepository extends BotUserRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, StickerUser::class);
    }

    protected function newUser(): BotUser
    {
        return new StickerUser();
    }
}
