<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'customer_name' => ['required', 'string', 'max:150'],
            'customer_phone' => ['required', 'string', 'regex:/^(09|\+639)\d{9}$/'],
            'customer_email' => ['nullable', 'required_if:payment_method,maya', 'email', 'max:180'],
            'region' => [
                'required',
                'string',
                Rule::exists('shipping_zones', 'region_code')->where('is_active', true),
            ],
            'province' => ['required', 'string', 'max:100'],
            'city_or_municipality' => ['required', 'string', 'max:120'],
            'barangay' => ['required', 'string', 'max:120'],
            'street_address' => ['required', 'string', 'max:255'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'notes' => ['nullable', 'string', 'max:500'],
            'payment_method' => ['required', Rule::in(['cod', 'gcash', 'bank_transfer', 'maya'])],
            'payment_reference' => ['nullable', 'string', 'max:120'],
            'idempotency_key' => ['required', 'string', 'max:100'],
            'save_address' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'customer_phone.regex' => 'Please enter a valid Philippine mobile number (e.g. 09171234567 or +639171234567).',
            'customer_email.required_if' => 'Email address is required when paying via online payment.',
        ];
    }
}
