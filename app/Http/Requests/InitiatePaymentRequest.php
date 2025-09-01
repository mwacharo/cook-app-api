<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
class InitiatePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'booking_id' => 'required|exists:bookings,id',
            'provider' => 'required|in:mpesa,stripe,flutterwave',
            'payment_details' => 'sometimes|array',
            'payment_details.phone' => 'required_if:provider,mpesa|regex:/^254[0-9]{9}$/',
            'payment_details.card_token' => 'required_if:provider,stripe|string',
            'payment_details.email' => 'required_if:provider,flutterwave|email',
            'return_url' => 'sometimes|url',
            'callback_url' => 'sometimes|url'
        ];
    }

    public function messages(): array
    {
        return [
            'booking_id.exists' => 'Invalid booking selected',
            'payment_details.phone.required_if' => 'Phone number is required for M-PESA payments',
            'payment_details.phone.regex' => 'Invalid Kenyan phone number format (254XXXXXXXXX)',
            'payment_details.card_token.required_if' => 'Card token is required for Stripe payments',
            'payment_details.email.required_if' => 'Email is required for Flutterwave payments'
        ];
    }
}
