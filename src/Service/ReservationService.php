<?php

namespace App\Service;

use App\Entity\Room;
use App\Repository\ReservationRepository;
use Doctrine\ORM\EntityManagerInterface;

class ReservationService
{
    private EntityManagerInterface $em;
    private ReservationRepository $reservationRepository;

    public function __construct(EntityManagerInterface $em, ReservationRepository $reservationRepository)
    {
        $this->em = $em;
        $this->reservationRepository = $reservationRepository;
    }

    public function isAvailable(Room $room, \DateTime $start, \DateTime $end, ?int $excludeReservationId = null): bool
    {
        $qb = $this->reservationRepository->createQueryBuilder('r')
            ->andWhere('r.room = :room')
            ->andWhere('r.startDate <= :end')
            ->andWhere('r.endDate >= :start')
            ->setParameter('room', $room)
            ->setParameter('start', $start->format('Y-m-d'))
            ->setParameter('end', $end->format('Y-m-d'));

        if ($excludeReservationId) {
            $qb->andWhere('r.id != :id')->setParameter('id', $excludeReservationId);
        }

        $conflicts = $qb->getQuery()->getResult();

        return count($conflicts) === 0;
    }

    public function calculateTotal(Room $room, \DateTime $start, \DateTime $end): float
    {
        $interval = $start->diff($end);
        $days = (int) $interval->format('%a');
        if ($days <= 0) {
            $days = 1;
        }

        return (float) ($room->getPrice() * $days);
    }
}
