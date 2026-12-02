<?php

namespace App\Http\Requests\Admin;

use App\Models\Event;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class UpdateEventRequest extends FormRequest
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
        /** @var Event $event */
        $event = $this->route('event');
        $organizerId = Auth::guard('organizer')->id();

        return [
            'name' => ['required', 'string', 'max:45'],
            'slug' => [
                'required',
                'string',
                'max:45',
                'regex:/^[a-z0-9-]+$/',
                Rule::unique('events', 'slug')
                    ->where('organizer_id', $organizerId)
                    ->ignore($event->id),
            ],
            'date' => ['required', 'date_format:Y-m-d'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Name is required.',
            'slug.required' => "Slug must not be empty and only contain a-z, 0-9 and '-'",
            'slug.regex' => "Slug must not be empty and only contain a-z, 0-9 and '-'",
            'slug.unique' => 'Slug is already used',
            'date.required' => 'Date is required.',
            'date.date_format' => 'Date must be in yyyy-mm-dd format.',
        ];
    }
}
