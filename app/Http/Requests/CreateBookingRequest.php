<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'cook_id' => 'required|exists:cooks,id',
            'start_at' => 'required|date|after:now',
            'end_at' => 'required|date|after:start_at',
            'address' => 'required|string|max:255',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'guest_count' => 'required|integer|min:1|max:20',
            'special_instructions' => 'sometimes|string|max:1000',
            'menu_items' => 'sometimes|array',
            'menu_items.*.name' => 'required_with:menu_items|string|max:100',
            'menu_items.*.description' => 'sometimes|string|max:500',
            'menu_items.*.dietary_info' => 'sometimes|array',
            'payment_provider' => 'required|in:mpesa,stripe,flutterwave',
            'payment_details' => 'sometimes|array'
        ];
    }

    public function messages(): array
    {
        return [
            'cook_id.exists' => 'Selected cook is not available',
            'start_at.after' => 'Booking must start in the future',
            'end_at.after' => 'End time must be after start time',
            'guest_count.max' => 'Maximum 20 guests allowed per booking'
        ];
    }

    protected function prepareForValidation(): void
    {
        // Convert date strings to Carbon instances for validation
        if ($this->has('start_at')) {
            $this->merge([
                'start_at' => \Carbon\Carbon::parse($this->start_at),
                'end_at' => \Carbon\Carbon::parse($this->end_at),
            ]);
        }
    }
}