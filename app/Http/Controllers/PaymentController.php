<?php

// Payment Controller
// namespace App\Http\Controllers\Api\V1;
namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Requests\InitiatePaymentRequest;
use App\Models\Booking;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;

class PaymentController extends Controller
{
    public function __construct(
        private PaymentService $paymentService
    ) {}

    /**
     * Initialize payment for booking
     */
    public function initiate(InitiatePaymentRequest $request): JsonResponse
    {
        try {
            $data = $request->validated();
            $booking = Booking::findOrFail($data['booking_id']);
            
            $this->authorize('pay', $booking);

            $paymentResult = $this->paymentService->initiate(
                $booking,
                $data['provider'],
                $data['payment_details'] ?? []
            );

            return response()->json([
                'success' => true,
                'message' => 'Payment initiated successfully',
                'data' => $paymentResult
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Payment initiation failed',
                'error' => $e->getMessage()
            ], 422);
        }
    }

    /**
     * Check payment status
     */
    public function status(string $reference): JsonResponse
    {
        $payment = \App\Models\Payment::where('reference', $reference)->firstOrFail();
        
        $this->authorize('view', $payment->booking);

        return response()->json([
            'success' => true,
            'data' => [
                'reference' => $payment->reference,
                'status' => $payment->status,
                'amount' => $payment->amount,
                'currency' => $payment->currency,
                'provider' => $payment->provider,
                'paid_at' => $payment->paid_at?->toISOString(),
                'booking_code' => $payment->booking->code
            ]
        ]);
    }
}
