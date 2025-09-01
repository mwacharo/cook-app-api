<?php

// StoreServiceTypeRequest.php
namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreServiceTypeRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true; // Adjust based on your authorization logic
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255|unique:service_types,name',
            'description' => 'nullable|string|max:1000',
            'icon' => 'nullable|string|max:255',
            'base_price' => 'required|numeric|min:0|max:99999999.99',
            'estimated_duration' => 'nullable|integer|min:1|max:1440', // max 24 hours
            'is_active' => 'boolean',
            'sort_order' => 'integer|min:0',
        ];
    }

    /**
     * Get custom validation messages.
     */
    public function messages(): array
    {
        return [
            'name.required' => 'The service type name is required.',
            'name.unique' => 'A service type with this name already exists.',
            'base_price.required' => 'The base price is required.',
            'base_price.numeric' => 'The base price must be a valid number.',
            'base_price.min' => 'The base price cannot be negative.',
            'estimated_duration.max' => 'Estimated duration cannot exceed 24 hours (1440 minutes).',
        ];
    }
}

// UpdateServiceTypeRequest.php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateServiceTypeRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true; // Adjust based on your authorization logic
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('service_types', 'name')->ignore($this->serviceType->id),
            ],
            'description' => 'nullable|string|max:1000',
            'icon' => 'nullable|string|max:255',
            'base_price' => 'required|numeric|min:0|max:99999999.99',
            'estimated_duration' => 'nullable|integer|min:1|max:1440', // max 24 hours
            'is_active' => 'boolean',
            'sort_order' => 'integer|min:0',
        ];
    }

    /**
     * Get custom validation messages.
     */
    public function messages(): array
    {
        return [
            'name.required' => 'The service type name is required.',
            'name.unique' => 'A service type with this name already exists.',
            'base_price.required' => 'The base price is required.',
            'base_price.numeric' => 'The base price must be a valid number.',
            'base_price.min' => 'The base price cannot be negative.',
            'estimated_duration.max' => 'Estimated duration cannot exceed 24 hours (1440 minutes).',
        ];
    }
}