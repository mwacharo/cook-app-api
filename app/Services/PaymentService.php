<?php
// Payment Service
namespace App\Services;

use App\Models\Booking;
use App\Models\Payment;
use App\Services\PaymentProviders\MpesaProvider;
use App\Services\PaymentProviders\StripeProvider;
use App\Services\PaymentProviders\FlutterwaveProvider;

class PaymentService
{
    private array $providers;

    public function __construct()
    {
        $this->providers = [
            'mpesa' => app(MpesaProvider::class),
            'stripe' => app(StripeProvider::class),
            'flutterwave' => app(FlutterwaveProvider::class),
        ];
    }

    /**
     * Initialize payment with selected provider
     */
    public function initiate(Booking $booking, string $provider, array $paymentDetails = []): array
    {
        if (!isset($this->providers[$provider])) {
            throw new \InvalidArgumentException("Unsupported payment provider: $provider");
        }

        // Create payment record
        $payment = Payment::create([
            'booking_id' => $booking->id,
            'provider' => $provider,
            'amount' => $booking->total,
            'currency' => $booking->currency,
            'status' => 'initiated',
            'type' => 'payment'
        ]);

        try {
            $providerResponse = $this->providers[$provider]->initiate($booking, $payment, $paymentDetails);
            
            $payment->update([
                'transaction_id' => $providerResponse['transaction_id'] ?? null,
                'provider_response' => $providerResponse,
                'status' => $providerResponse['status'] ?? 'pending'
            ]);

            return [
                'payment_id' => $payment->id,
                'reference' => $payment->reference,
                'provider_response' => $providerResponse,
                'status' => $payment->status
            ];

        } catch (\Exception $e) {
            $payment->update([
                'status' => 'failed',
                'provider_response' => ['error' => $e->getMessage()]
            ]);

            throw $e;
        }
    }

    /**
     * Process webhook from payment provider
     */
    public function processWebhook(string $provider, array $payload, string $signature = null): bool
    {
        if (!isset($this->providers[$provider])) {
            return false;
        }

        return $this->providers[$provider]->processWebhook($payload, $signature);
    }

    /**
     * Process refund
     */
    public function refund(Booking $booking, float $amount): bool
    {
        $originalPayment = $booking->payments()
            ->where('status', 'paid')
            ->where('type', 'payment')
            ->first();

        if (!$originalPayment) {
            throw new \Exception('No successful payment found for refund');
        }

        $refundPayment = Payment::create([
            'booking_id' => $booking->id,
            'provider' => $originalPayment->provider,
            'amount' => $amount,
            'currency' => $originalPayment->currency,
            'status' => 'initiated',
            'type' => 'refund'
        ]);

        try {
            $provider = $this->providers[$originalPayment->provider];
            $result = $provider->refund($originalPayment, $refundPayment, $amount);
            
            $refundPayment->update([
                'status' => $result['status'] ?? 'processed',
                'transaction_id' => $result['transaction_id'] ?? null,
                'provider_response' => $result
            ]);

            return $result['success'] ?? false;

        } catch (\Exception $e) {
            $refundPayment->update([
                'status' => 'failed',
                'provider_response' => ['error' => $e->getMessage()]
            ]);

            throw $e;
        }
    }
}