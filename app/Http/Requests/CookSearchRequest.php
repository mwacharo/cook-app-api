<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
class CookSearchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'lat' => 'required_with:lng|numeric|between:-90,90',
            'lng' => 'required_with:lat|numeric|between:-180,180',
            'radius' => 'sometimes|integer|min:1|max:50',
            'cuisine' => 'sometimes|string|in:italian,mexican,asian,american,mediterranean,indian,french,thai,japanese,middle_eastern',
            'min_rating' => 'sometimes|numeric|between:1,5',
            'max_price' => 'sometimes|numeric|min:0',
            'availability_date' => 'sometimes|date|after_or_equal:today',
            'availability_time' => 'sometimes|date_format:H:i',
            'sort_by' => 'sometimes|in:distance,rating,price,popularity',
            'sort_order' => 'sometimes|in:asc,desc',
            'per_page' => 'sometimes|integer|min:1|max:50',
            'page' => 'sometimes|integer|min:1'
        ];
    }

    public function messages(): array
    {
        return [
            'lat.required_with' => 'Latitude is required when longitude is provided',
            'lng.required_with' => 'Longitude is required when latitude is provided',
            'cuisine.in' => 'Invalid cuisine type selected',
            'radius.max' => 'Search radius cannot exceed 50km'
        ];
    }
}