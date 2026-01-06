<?php

namespace App\Repository;

use App\Entity\Room;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Room>
 */
class RoomRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Room::class);
    }

    public function findWithFilters(?string $city, ?string $sort): array
    {
        $qb = $this->createQueryBuilder('r');

        if ($city) {
            $qb->andWhere('LOWER(r.city) = :city')
                ->setParameter('city', mb_strtolower($city));
        }

        $orderBy = match ($sort) {
            'price_asc' => ['r.price', 'ASC'],
            'price_desc' => ['r.price', 'DESC'],
            'city' => ['r.city', 'ASC'],
            default => ['r.createdAT', 'DESC'],
        };

        $qb->orderBy($orderBy[0], $orderBy[1]);

        return $qb->getQuery()->getResult();
    }

    public function findDistinctCities(): array
    {
        $results = $this->createQueryBuilder('r')
            ->select('LOWER(r.city) AS city')
            ->groupBy('city')
            ->orderBy('city', 'ASC')
            ->getQuery()
            ->getScalarResult();

        return array_map(static fn ($row) => (string) $row['city'], $results);
    }

    //    /**
    //     * @return Room[] Returns an array of Room objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('r')
    //            ->andWhere('r.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('r.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?Room
    //    {
    //        return $this->createQueryBuilder('r')
    //            ->andWhere('r.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}
