<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class JoinQueueRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true; // Allow both authenticated and guest users
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        $rules = [
            'services' => 'required|array|min:1',
            'services.*.service_id' => 'required|exists:services,id',
            'customer_name' => 'required|string|max:255',
            'customer_phone' => 'required|string|max:20',
            'customer_email' => 'nullable|email|max:255',
            'customer_notes' => 'nullable|string|max:1000',
        ];

        // Add scheduled_time validation for appointments
        if ($this->input('type') === 'appointment') {
            $rules['scheduled_time'] = 'required|date|after:now';
        }

        return $rules;
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'service_id.required' => 'Please select a service.',
            'service_id.exists' => 'The selected service is not available.',
            'customer_name.required' => 'Please enter your name.',
            'customer_phone.required' => 'Please enter your phone number.',
            'customer_email.email' => 'Please enter a valid email address.',
            'scheduled_time.required' => 'Please select an appointment time.',
            'scheduled_time.after' => 'Appointment time must be in the future.',
            'customer_notes.max' => 'Notes cannot exceed 1000 characters.',
        ];
    }

    /**
     * Get custom attributes for validator errors.
     */
    public function attributes(): array
    {
        return [
            'service_id' => 'service',
            'customer_name' => 'name',
            'customer_phone' => 'phone number',
            'customer_email' => 'email address',
            'customer_notes' => 'notes',
            'scheduled_time' => 'appointment time',
        ];
    }
}
