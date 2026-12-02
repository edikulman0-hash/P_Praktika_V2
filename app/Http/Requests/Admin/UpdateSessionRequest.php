<?php

namespace App\Http\Requests\Admin;

use App\Models\Event;
use App\Models\Session;
use Illuminate\Support\Facades\Auth;

class UpdateSessionRequest extends StoreSessionRequest
{
    public function authorize(): bool
    {
        /** @var Event $event */
        $event = $this->route('event');
        /** @var Session $session */
        $session = $this->route('session');
        $organizer = Auth::guard('organizer')->user();

        if ($organizer === null || !$organizer->can('manage', $event)) {
            return false;
        }

        return (int) $session->room->channel->event_id === (int) $event->id;
    }
}
