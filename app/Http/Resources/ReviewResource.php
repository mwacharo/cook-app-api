<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReviewResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'reviewer' => new UserResource($this->whenLoaded('reviewer')),
            'reviewer_type' => $this->reviewer_type,
            'rating' => $this->rating,
            'comment' => $this->comment,
            'criteria_ratings' => $this->criteria_ratings,
            'is_verified' => $this->is_verified,
            'created_at' => $this->created_at->toISOString()
        ];
    }
}
