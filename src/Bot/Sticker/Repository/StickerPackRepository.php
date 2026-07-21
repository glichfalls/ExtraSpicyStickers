<?php

namespace App\Bot\Sticker\Repository;

use App\Bot\Sticker\Entity\StickerPack;
use App\Bot\Sticker\Entity\StickerUser;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<StickerPack>
 */
class StickerPackRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, StickerPack::class);
    }

    /** @return StickerPack[] */
    public function findAllByUser(StickerUser $user): array
    {
        return $this->findBy(['user' => $user], ['createdAt' => 'ASC']);
    }

    public function countByUser(StickerUser $user): int
    {
        return (int) $this->createQueryBuilder('p')
            ->select('COUNT(p.id)')
            ->where('p.user = :user')
            ->setParameter('user', $user)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function save(StickerPack $stickerPack): void
    {
        $this->getEntityManager()->persist($stickerPack);
        $this->getEntityManager()->flush();
    }
}
