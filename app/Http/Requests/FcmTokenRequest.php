<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class FcmTokenRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return auth()->check();
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'device_token' => [
                'required',
                'string',
                'min:100',
                'max:500',
                'regex:/^[A-Za-z0-9_:\-.]+$/',
            ],
            'device_type' => [
                'sometimes',
                'string',
                'in:web,android,ios',
            ],
            'device_id' => [
                'sometimes',
                'nullable',
                'string',
                'max:255',
            ],
            'app_version' => [
                'sometimes',
                'nullable',
                'string',
                'max:50',
            ],
            'phone' => [
                'sometimes',
                'nullable',
                'string',
                'max:20',
                'regex:/^(\+61|0)4\d{8}$/',
            ],
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'device_token.required' => 'Device token is required',
            'device_token.min' => 'Device token must be at least 100 characters',
            'device_token.max' => 'Device token must not exceed 500 characters',
            'device_token.regex' => 'Device token contains invalid characters',
            'device_type.in' => 'Device type must be web, android, or ios',
            'device_id.max' => 'Device ID must not exceed 255 characters',
            'app_version.max' => 'App version must not exceed 50 characters',
            'phone.max' => 'Phone number must not exceed 20 characters',
            'phone.regex' => 'Phone number contains invalid characters',
        ];
    }

    /**
     * Get custom attributes for validator errors.
     */
    public function attributes(): array
    {
        return [
            'device_token' => 'device token',
            'device_type' => 'device type',
            'device_id' => 'device ID',
            'app_version' => 'app version',
            'phone' => 'phone number',
        ];
    }
}
