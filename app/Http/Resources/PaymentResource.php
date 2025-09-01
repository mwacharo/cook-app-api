<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'provider' => $this->provider,
            'reference' => $this->reference,
            'transaction_id' => $this->transaction_id,
            'amount' => number_format($this->amount, 2),
            'currency' => $this->currency,
            'status' => $this->status,
            'type' => $this->type,
            'paid_at' => $this->paid_at?->toISOString(),
            'created_at' => $this->created_at->toISOString()
        ];
    }
}
