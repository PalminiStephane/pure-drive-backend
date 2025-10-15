<?php

namespace App\Controller;

use App\Entity\Booking;
use App\Entity\Driver;
use App\Service\PricingService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

/**
 * @Route("/api/bookings", name="api_bookings_")
 */
class BookingController extends AbstractController
{
    private $em;
    private $pricingService;

    public function __construct(
        EntityManagerInterface $em,
        PricingService $pricingService
    ) {
        $this->em = $em;
        $this->pricingService = $pricingService;
    }

    /**
     * @Route("", methods={"POST"})
     */
    public function create(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        $driver = $this->em->getRepository(Driver::class)->find($data['driver_id']);
        if (!$driver) {
            return $this->json(['error' => 'Chauffeur non trouvé'], Response::HTTP_NOT_FOUND);
        }

        $booking = new Booking();
        $booking->setDriver($driver);
        $booking->setCustomerName($data['customer_name']);
        $booking->setCustomerPhone($data['customer_phone']);
        $booking->setCustomerEmail($data['customer_email'] ?? null);
        $booking->setPickupAddress($data['pickup_address']);
        $booking->setDropoffAddress($data['dropoff_address']);
        $booking->setPickupDate(new \DateTime($data['pickup_date']));
        $booking->setPassengers($data['passengers']);
        $booking->setDistance($data['distance']);
        $booking->setDuration($data['duration']);
        $booking->setNotes($data['notes'] ?? null);
        $booking->setStatus('pending');

        $price = $this->pricingService->calculatePrice(
            $data['distance'],
            new \DateTime($data['pickup_date'])
        );
        $booking->setPrice($price);

        $this->em->persist($booking);
        $this->em->flush();

        return $this->json([
            'id' => $booking->getId(),
            'price' => $price,
            'status' => $booking->getStatus(),
        ], Response::HTTP_CREATED);
    }

    /**
     * @Route("/{id}", methods={"GET"})
     */
    public function show(int $id): JsonResponse
    {
        $booking = $this->em->getRepository(Booking::class)->find($id);
        
        if (!$booking) {
            return $this->json(['error' => 'Réservation non trouvée'], Response::HTTP_NOT_FOUND);
        }

        return $this->json([
            'id' => $booking->getId(),
            'customer_name' => $booking->getCustomerName(),
            'customer_phone' => $booking->getCustomerPhone(),
            'pickup_address' => $booking->getPickupAddress(),
            'dropoff_address' => $booking->getDropoffAddress(),
            'pickup_date' => $booking->getPickupDate()->format('c'),
            'passengers' => $booking->getPassengers(),
            'distance' => $booking->getDistance(),
            'duration' => $booking->getDuration(),
            'price' => $booking->getPrice(),
            'status' => $booking->getStatus(),
            'driver' => [
                'id' => $booking->getDriver()->getId(),
                'name' => $booking->getDriver()->getName(),
            ],
        ]);
    }

    /**
     * @Route("/calculate-price", methods={"POST"})
     */
    public function calculatePrice(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        
        $price = $this->pricingService->calculatePrice(
            $data['distance'],
            new \DateTime($data['date'])
        );

        return $this->json([
            'price' => $price,
            'formatted' => number_format($price, 2, ',', ' ') . ' €'
        ]);
    }

    /**
     * @Route("", methods={"GET"})
     */
    public function list(Request $request): JsonResponse
    {
        $qb = $this->em->getRepository(Booking::class)->createQueryBuilder('b');
        
        if ($status = $request->query->get('status')) {
            $qb->andWhere('b.status = :status')->setParameter('status', $status);
        }
        
        if ($driverId = $request->query->get('driver_id')) {
            $qb->andWhere('b.driver = :driverId')->setParameter('driverId', $driverId);
        }
        
        $bookings = $qb->getQuery()->getResult();

        $data = array_map(function($booking) {
            return [
                'id' => $booking->getId(),
                'customer_name' => $booking->getCustomerName(),
                'pickup_date' => $booking->getPickupDate()->format('c'),
                'price' => $booking->getPrice(),
                'status' => $booking->getStatus(),
            ];
        }, $bookings);

        return $this->json($data);
    }
}