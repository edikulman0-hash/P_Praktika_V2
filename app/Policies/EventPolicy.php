<?php

namespace App\Policies;

use App\Models\Event;
use App\Models\Organizer;

class EventPolicy
{
    public function manage(Organizer $organizer, Event $event): bool
    {
        return (int) $event->organizer_id === (int) $organizer->id;
    }
}
