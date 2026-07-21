<?php

namespace App\Core\Repository;

use App\Core\Entity\Bot;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Bot>
 */
class BotRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Bot::class);
    }

    public function findOneByName(string $name): ?Bot
    {
        return $this->findOneBy(['name' => $name]);
    }

    /** @return Bot[] */
    public function findEnabled(): array
    {
        return $this->findBy(['enabled' => true], ['name' => 'ASC']);
    }

    public function save(Bot $bot): void
    {
        $this->getEntityManager()->persist($bot);
        $this->getEntityManager()->flush();
    }
}
