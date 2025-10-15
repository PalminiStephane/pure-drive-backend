<?php

namespace App\Service;

use App\Entity\Driver;
use App\Entity\Booking;
use Doctrine\ORM\EntityManagerInterface;

class CalendarService
{
    private $em;
    private const SAFETY_BUFFER_MINUTES = 20;

    public function __construct(EntityManagerInterface $em)
    {
        $this->em = $em;
    }

    public function checkAvailability(
        Driver $driver,
        \DateTime $startDate,
        int $durationMinutes
    ): bool {
        $endDate = clone $startDate;
        $endDate->modify("+{$durationMinutes} minutes");
        $endDate->modify("+" . self::SAFETY_BUFFER_MINUTES . " minutes");

        $bookings = $this->em->getRepository(Booking::class)
            ->createQueryBuilder('b')
            ->where('b.driver = :driver')
            ->andWhere('b.status IN (:statuses)')
            ->andWhere('b.pickupDate < :endDate')
            ->setParameter('driver', $driver)
            ->setParameter('statuses', ['pending', 'confirmed'])
            ->setParameter('endDate', $endDate)
            ->getQuery()
            ->getResult();

        foreach ($bookings as $booking) {
            $bookingEnd = clone $booking->getPickupDate();
            $bookingEnd->modify("+{$booking->getDuration()} minutes");

            if ($startDate < $bookingEnd && $endDate > $booking->getPickupDate()) {
                return false;
            }
        }

        return true;
    }

    public function getBusySlots(
        Driver $driver,
        \DateTime $startDate,
        \DateTime $endDate
    ): array {
        $bookings = $this->em->getRepository(Booking::class)
            ->createQueryBuilder('b')
            ->where('b.driver = :driver')
            ->andWhere('b.status IN (:statuses)')
            ->andWhere('b.pickupDate BETWEEN :start AND :end')
            ->setParameter('driver', $driver)
            ->setParameter('statuses', ['pending', 'confirmed'])
            ->setParameter('start', $startDate)
            ->setParameter('end', $endDate)
            ->orderBy('b.pickupDate', 'ASC')
            ->getQuery()
            ->getResult();

        $slots = [];
        foreach ($bookings as $booking) {
            $endTime = clone $booking->getPickupDate();
            $endTime->modify("+{$booking->getDuration()} minutes");

            $slots[] = [
                'start' => $booking->getPickupDate()->format('c'),
                'end' => $endTime->format('c'),
                'booking_id' => $booking->getId(),
            ];
        }

        return $slots;
    }
}