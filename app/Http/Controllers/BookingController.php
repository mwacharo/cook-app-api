<?php

// Booking Controller
// namespace App\Http\Controllers\Api\V1;
namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Requests\CreateBookingRequest;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Services\BookingService;
use App\Services\PricingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    public function __construct(
        private BookingService $bookingService,
        private PricingService $pricingService
    ) {}

    /**
     * Get user's bookings with smart filtering
     */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'status' => 'sometimes|in:pending,accepted,in_progress,completed,cancelled',
            'type' => 'sometimes|in:upcoming,past,active',
            'per_page' => 'sometimes|integer|min:1|max:50'
        ]);

        $query = Booking::forUser(auth()->id())
            ->with([
                'client:id,first_name,last_name,avatar_url',
                'cook.user:id,first_name,last_name,avatar_url',
                'cook:id,user_id,rating_avg,cuisines'
            ])
            ->latest();

        // Apply filters
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('type')) {
            match($request->type) {
                'upcoming' => $query->upcoming(),
                'past' => $query->past(),
                'active' => $query->active(),
            };
        }

        $bookings = $query->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => BookingResource::collection($bookings),
            'meta' => [
                'total' => $bookings->total(),
                'per_page' => $bookings->perPage(),
                'current_page' => $bookings->currentPage(),
                'last_page' => $bookings->lastPage()
            ]
        ]);
    }

    /**
     * Get pricing quote for booking
     */
    public function quote(CreateBookingRequest $request): JsonResponse
    {
        $data = $request->validated();
        
        $quote = $this->pricingService->calculateQuote($data);

        return response()->json([
            'success' => true,
            'data' => $quote
        ]);
    }

    /**
     * Create new booking with payment initialization
     */
    public function store(CreateBookingRequest $request): JsonResponse
    {
        try {
            \DB::beginTransaction();
            
            $booking = $this->bookingService->create(
                auth()->user(),
                $request->validated()
            );
            
            \DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Booking created successfully',
                'data' => new BookingResource($booking->load([
                    'cook.user:id,first_name,last_name,phone',
                    'payments:id,booking_id,status,reference,amount'
                ]))
            ], 201);

        } catch (\Exception $e) {
            \DB::rollBack();
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to create booking',
                'error' => $e->getMessage()
            ], 422);
        }
    }

    /**
     * Accept booking (cook only)
     */
    public function accept(Booking $booking): JsonResponse
    {
        $this->authorize('accept', $booking);

        try {
            $this->bookingService->accept($booking, auth()->user());

            return response()->json([
                'success' => true,
                'message' => 'Booking accepted successfully',
                'data' => new BookingResource($booking->fresh())
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 422);
        }
    }

    /**
     * Start booking (check-in)
     */
    public function start(Booking $booking): JsonResponse
    {
        $this->authorize('start', $booking);

        try {
            $this->bookingService->start($booking);

            return response()->json([
                'success' => true,
                'message' => 'Booking started successfully',
                'data' => new BookingResource($booking->fresh())
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 422);
        }
    }

    /**
     * Complete booking
     */
    public function complete(Booking $booking): JsonResponse
    {
        $this->authorize('complete', $booking);

        try {
            $this->bookingService->complete($booking);

            return response()->json([
                'success' => true,
                'message' => 'Booking completed successfully',
                'data' => new BookingResource($booking->fresh())
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 422);
        }
    }

    /**
     * Cancel booking
     */
    public function cancel(Booking $booking, Request $request): JsonResponse
    {
        $this->authorize('cancel', $booking);
        
        $request->validate([
            'reason' => 'required|string|max:500'
        ]);

        try {
            $this->bookingService->cancel(
                $booking, 
                auth()->user(), 
                $request->reason
            );

            return response()->json([
                'success' => true,
                'message' => 'Booking cancelled successfully',
                'data' => new BookingResource($booking->fresh())
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 422);
        }
    }
}