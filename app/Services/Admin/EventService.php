<?php

namespace App\Services\Admin;

use App\Models\Event;
use App\Models\Organizer;
use App\Models\Session;
use Illuminate\Database\Eloquent\Collection;

class EventService
{
    public function getOrganizerEvents(Organizer $organizer): Collection
    {
        return $organizer->events()
            ->withCount('registrations')
            ->orderBy('date', 'asc')
            ->get();
    }

    public function createEvent(Organizer $organizer, array $data): Event
    {
        return Event::create([
            'organizer_id' => $organizer->id,
            'name' => $data['name'],
            'slug' => $data['slug'],
            'date' => $data['date'],
        ]);
    }

    public function getEventDetails(Event $event): array
    {
        $event->load([
            'tickets',
            'channels' => function ($query) {
                $query->withCount(['sessions', 'rooms'])->with('rooms');
            },
        ]);

        $sessions = Session::whereHas('room.channel', fn ($q) => $q->where('event_id', $event->id))
            ->with('room.channel')
            ->orderBy('start', 'asc')
            ->get();

        $rooms = $event->channels->flatMap->rooms;

        return compact('event', 'sessions', 'rooms');
    }

    public function updateEvent(Event $event, array $data): Event
    {
        $event->update($data);

        return $event;
    }
}
