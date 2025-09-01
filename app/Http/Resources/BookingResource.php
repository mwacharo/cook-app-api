<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;


class BookingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'client' => new UserResource($this->whenLoaded('client')),
            'cook' => new CookResource($this->whenLoaded('cook')),
            'location' => [
                'address' => $this->address,
                'latitude' => $this->latitude,
                'longitude' => $this->longitude
            ],
            'timing' => [
                'start_at' => $this->start_at->toISOString(),
                'end_at' => $this->end_at->toISOString(),
                'duration_hours' => $this->getDurationInHours(),
                'requested_at' => $this->requested_at->toISOString(),
                'accepted_at' => $this->accepted_at?->toISOString(),
                'started_at' => $this->started_at?->toISOString(),
                'completed_at' => $this->completed_at?->toISOString()
            ],
            'status' => $this->status,
            'pricing' => [
                'subtotal' => number_format($this->subtotal, 2),
                'platform_fee' => number_format($this->platform_fee, 2),
                'tax' => number_format($this->tax, 2),
                'total' => number_format($this->total, 2),
                'currency' => $this->currency
            ],
            'details' => [
                'guest_count' => $this->guest_count,
                'menu_items' => $this->menu_items,
                'special_instructions' => $this->special_instructions
            ],
            'payments' => PaymentResource::collection($this->whenLoaded('payments')),
            'reviews' => ReviewResource::collection($this->whenLoaded('reviews')),
            'dispute' => new DisputeResource($this->whenLoaded('dispute')),
            'can_be_cancelled' => $this->canBeCancelled(),
            'can_be_started' => $this->canBeStarted(),
            'created_at' => $this->created_at->toISOString(),
            'updated_at' => $this->updated_at->toISOString()
        ];
    }
}