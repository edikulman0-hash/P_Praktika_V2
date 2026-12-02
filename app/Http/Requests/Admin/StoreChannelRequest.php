<?php

namespace App\Http\Requests\Admin;

use App\Models\Event;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class StoreChannelRequest extends FormRequest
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
        return [
            'name' => ['required', 'string', 'max:45'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Name is required.',
        ];
    }
}
