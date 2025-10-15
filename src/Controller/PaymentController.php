<?php

namespace App\Controller;

use App\Entity\Booking;
use App\Service\StripeService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

/**
 * @Route("/api/payments", name="api_payments_")
 */
class PaymentController extends AbstractController
{
    private $em;
    private $stripeService;

    public function __construct(
        EntityManagerInterface $em,
        StripeService $stripeService
    ) {
        $this->em = $em;
        $this->stripeService = $stripeService;
    }

    /**
     * @Route("/create-intent", methods={"POST"})
     */
    public function createIntent(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        
        $booking = $this->em->getRepository(Booking::class)->find($data['booking_id']);
        
        if (!$booking) {
            return $this->json(['error' => 'Réservation non trouvée'], Response::HTTP_NOT_FOUND);
        }

        try {
            $paymentIntent = $this->stripeService->createPaymentIntent(
                $booking->getPrice(),
                $booking->getId()
            );

            $booking->setPaymentIntentId($paymentIntent->id);
            $this->em->flush();

            return $this->json([
                'client_secret' => $paymentIntent->client_secret,
                'payment_intent_id' => $paymentIntent->id,
            ]);
        } catch (\Exception $e) {
            return $this->json(['error' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        }
    }

    /**
     * @Route("/confirm", methods={"POST"})
     */
    public function confirmPayment(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        
        try {
            $paymentIntent = $this->stripeService->confirmPayment($data['payment_intent_id']);

            if ($paymentIntent->status === 'succeeded') {
                $booking = $this->em->getRepository(Booking::class)
                    ->findOneBy(['paymentIntentId' => $paymentIntent->id]);
                
                if ($booking) {
                    $booking->setStatus('confirmed');
                    $this->em->flush();
                }

                return $this->json([
                    'status' => 'success',
                    'message' => 'Paiement confirmé',
                ]);
            }

            return $this->json([
                'status' => 'failed',
                'message' => 'Paiement échoué',
            ], Response::HTTP_BAD_REQUEST);
        } catch (\Exception $e) {
            return $this->json(['error' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        }
    }
}