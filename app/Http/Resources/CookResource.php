<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CookResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user' => new UserResource($this->whenLoaded('user')),
            'bio' => $this->bio,
            'cuisines' => $this->cuisines,
            'specialties' => $this->specialties,
            'experience_years' => $this->experience_years,
            'base_rate' => number_format($this->base_rate, 2),
            'hourly_rate' => number_format($this->hourly_rate, 2),
            'service_radius_km' => $this->service_radius_km,
            'location' => [
                'lat' => $this->location?->latitude,
                'lng' => $this->location?->longitude
            ],
            'rating' => [
                'average' => number_format($this->rating_avg, 2),
                'count' => $this->rating_count
            ],
            'booking_count' => $this->booking_count,
            'verification_status' => $this->verification_status,
            'is_available' => $this->is_available,
            'verified_at' => $this->verified_at?->toISOString(),
            'reviews' => ReviewResource::collection($this->whenLoaded('reviews')),
            'availability_slots' => AvailabilitySlotResource::collection($this->whenLoaded('availabilitySlots')),
            'distance_km' => $this->when(
                $request->has('lat') && $request->has('lng'),
                fn() => $this->getDistanceFromPoint($request->lat, $request->lng)
            ),
            'created_at' => $this->created_at->toISOString()
        ];
    }
}
