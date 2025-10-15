<?php

namespace App\Service;

use Stripe\Stripe;
use Stripe\PaymentIntent;

class StripeService
{
    public function __construct(string $stripeSecretKey)
    {
        Stripe::setApiKey($stripeSecretKey);
    }

    public function createPaymentIntent(float $amount, int $bookingId): PaymentIntent
    {
        return PaymentIntent::create([
            'amount' => (int) ($amount * 100),
            'currency' => 'eur',
            'metadata' => [
                'booking_id' => $bookingId,
            ],
            'automatic_payment_methods' => [
                'enabled' => true,
            ],
        ]);
    }

    public function confirmPayment(string $paymentIntentId): PaymentIntent
    {
        return PaymentIntent::retrieve($paymentIntentId);
    }

    public function refundPayment(string $paymentIntentId, ?float $amount = null): void
    {
        $paymentIntent = PaymentIntent::retrieve($paymentIntentId);
        
        $refundData = ['payment_intent' => $paymentIntentId];
        
        if ($amount !== null) {
            $refundData['amount'] = (int) ($amount * 100);
        }
        
        \Stripe\Refund::create($refundData);
    }
}