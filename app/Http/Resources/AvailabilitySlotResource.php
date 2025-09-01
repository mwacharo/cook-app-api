<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AvailabilitySlotResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'start_at' => $this->start_at->toISOString(),
            'end_at' => $this->end_at->toISOString(),
            'is_recurring' => $this->is_recurring,
            'weekday' => $this->weekday,
            'status' => $this->status,
            'notes' => $this->notes
        ];
    }
}
