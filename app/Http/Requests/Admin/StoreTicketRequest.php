<?php

namespace App\Http\Requests\Admin;

use App\Models\Event;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class StoreTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Event $event */
        $event = $this->route('event');
        $organizer = Auth::guard('organizer')->user();

        return $organizer !== null && $organizer->can('manage', $event);
    }

    public function rules(): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:45'],
            'cost' => ['required', 'numeric', 'min:0'],
            'special_validity' => ['nullable', 'in:amount,date'],
        ];

        $validityType = $this->input('special_validity');

        if ($validityType === 'amount') {
            $rules['amount'] = ['required', 'integer', 'min:1'];
        } elseif ($validityType === 'date') {
            $rules['valid_until'] = ['required', 'date_format:Y-m-d H:i'];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Name is required.',
            'cost.required' => 'Cost is required.',
            'amount.required' => 'Maximum amount is required.',
            'valid_until.required' => 'Valid until date is required.',
            'valid_until.date_format' => 'Date must be in yyyy-mm-dd HH:MM format.',
        ];
    }
}
