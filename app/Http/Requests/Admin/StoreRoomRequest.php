<?php

namespace App\Http\Requests\Admin;

use App\Models\Event;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class StoreRoomRequest extends FormRequest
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

        return [
            'name' => ['required', 'string', 'max:45'],
            'channel' => [
                'required',
                Rule::exists('channels', 'id')->where('event_id', $event->id),
            ],
            'capacity' => ['required', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Name is required.',
            'channel.required' => 'Channel is required.',
            'capacity.required' => 'Capacity is required.',
        ];
    }
}
