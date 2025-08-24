<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LocationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'address' => 'nullable|string|max:500',
            'phone' => 'nullable|phone:AU|max:20',
            'email' => 'nullable|email|max:255',
            'status' => 'required|in:active,inactive,maintenance',
            'opening_hours' => 'nullable|array',
            'opening_hours.*.open' => 'nullable|date_format:H:i',
            'opening_hours.*.close' => 'nullable|date_format:H:i|after:opening_hours.*.open',
            'opening_hours.*.closed' => 'boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'phone.phone' => 'The phone number is not valid.',
        ];
    }
}
