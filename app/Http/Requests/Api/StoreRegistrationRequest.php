<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class StoreRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->attributes->get('attendee') !== null;
    }

    public function rules(): array
    {
        return [
            'ticket_id' => ['required', 'integer'],
            'session_ids' => ['nullable', 'array'],
            'session_ids.*' => ['integer'],
        ];
    }
}
