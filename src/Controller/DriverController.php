<?php

namespace App\Controller;

use App\Entity\Driver;
use App\Service\CalendarService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

/**
 * @Route("/api/drivers", name="api_drivers_")
 */
class DriverController extends AbstractController
{
    private $em;
    private $calendarService;

    public function __construct(
        EntityManagerInterface $em,
        CalendarService $calendarService
    ) {
        $this->em = $em;
        $this->calendarService = $calendarService;
    }

    /**
     * @Route("", methods={"GET"})
     */
    public function list(): JsonResponse
    {
        $drivers = $this->em->getRepository(Driver::class)->findBy(['active' => true]);
        
        $data = array_map(function($driver) {
            return [
                'id' => $driver->getId(),
                'name' => $driver->getName(),
                'vehicle' => $driver->getVehicule(),
                'phone' => $driver->getPhone(),
                'email' => $driver->getEmail(),
            ];
        }, $drivers);
        
        return $this->json($data);
    }

    /**
     * @Route("/{id}", methods={"GET"})
     */
    public function show(int $id): JsonResponse
    {
        $driver = $this->em->getRepository(Driver::class)->find($id);
        
        if (!$driver) {
            return $this->json(['error' => 'Chauffeur non trouvé'], Response::HTTP_NOT_FOUND);
        }

        return $this->json([
            'id' => $driver->getId(),
            'name' => $driver->getName(),
            'vehicle' => $driver->getVehicule(),
            'phone' => $driver->getPhone(),
            'email' => $driver->getEmail(),
        ]);
    }

    /**
     * @Route("/{id}/availability", methods={"GET"})
     */
    public function checkAvailability(int $id, Request $request): JsonResponse
    {
        $driver = $this->em->getRepository(Driver::class)->find($id);
        
        if (!$driver) {
            return $this->json(['error' => 'Chauffeur non trouvé'], Response::HTTP_NOT_FOUND);
        }

        $date = new \DateTime($request->query->get('date'));
        $duration = (int) $request->query->get('duration', 90);

        $available = $this->calendarService->checkAvailability($driver, $date, $duration);

        return $this->json([
            'available' => $available,
            'driver_id' => $id,
            'date' => $date->format('c'),
            'duration' => $duration
        ]);
    }

    /**
     * @Route("/{id}/busy-slots", methods={"GET"})
     */
    public function getBusySlots(int $id, Request $request): JsonResponse
    {
        $driver = $this->em->getRepository(Driver::class)->find($id);
        
        if (!$driver) {
            return $this->json(['error' => 'Chauffeur non trouvé'], Response::HTTP_NOT_FOUND);
        }

        $startDate = new \DateTime($request->query->get('start_date'));
        $endDate = new \DateTime($request->query->get('end_date'));

        $busySlots = $this->calendarService->getBusySlots($driver, $startDate, $endDate);

        return $this->json(['busy_slots' => $busySlots]);
    }
}