<?php

namespace App\Http\Requests\Admin;

use App\Models\Event;
use App\Models\Room;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class StoreSessionRequest extends FormRequest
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
        $roomIds = Room::whereHas('channel', fn ($q) => $q->where('event_id', $event->id))
            ->pluck('id')
            ->all();

        return [
            'type' => ['required', 'in:talk,workshop'],
            'title' => ['required', 'string', 'max:255'],
            'speaker' => ['required', 'string', 'max:45'],
            'room' => ['required', Rule::in($roomIds)],
            'cost' => ['nullable', 'numeric', 'min:0'],
            'start' => ['required', 'date_format:Y-m-d H:i'],
            'end' => ['required', 'date_format:Y-m-d H:i', 'after:start'],
            'description' => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Title is required.',
            'speaker.required' => 'Speaker is required.',
            'room.required' => 'Room is required.',
            'start.required' => 'Start time is required.',
            'start.date_format' => 'Start must be in yyyy-mm-dd HH:MM format.',
            'end.required' => 'End time is required.',
            'end.date_format' => 'End must be in yyyy-mm-dd HH:MM format.',
            'end.after' => 'End time must be after start time.',
            'description.required' => 'Description is required.',
        ];
    }
}
