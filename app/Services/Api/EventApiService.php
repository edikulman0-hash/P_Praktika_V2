<?php

namespace App\Services\Api;

use App\Models\Event;
use App\Models\Organizer;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class EventApiService
{
    public function getAllEvents(): array
    {
        return Event::with('organizer')
            ->orderBy('date', 'asc')
            ->get()
            ->map(fn (Event $event) => [
                'id' => $event->id,
                'name' => $event->name,
                'slug' => $event->slug,
                'date' => $event->date,
                'organizer' => [
                    'id' => $event->organizer->id,
                    'name' => $event->organizer->name,
                    'slug' => $event->organizer->slug,
                ],
            ])
            ->all();
    }

    public function getEventDetails(string $organizerSlug, string $eventSlug): array
    {
        $organizer = Organizer::where('slug', $organizerSlug)->first();
        if (!$organizer) {
            throw new ModelNotFoundException('Organizer not found');
        }

        $event = Event::where('organizer_id', $organizer->id)
            ->where('slug', $eventSlug)
            ->with([
                'channels.rooms.sessions',
                'tickets' => fn ($query) => $query->withCount('registrations'),
            ])
            ->first();

        if (!$event) {
            throw new ModelNotFoundException('Event not found');
        }

        return [
            'id' => $event->id,
            'name' => $event->name,
            'slug' => $event->slug,
            'date' => $event->date,
            'channels' => $event->channels->map(fn ($channel) => [
                'id' => $channel->id,
                'name' => $channel->name,
                'rooms' => $channel->rooms->map(fn ($room) => [
                    'id' => $room->id,
                    'name' => $room->name,
                    'sessions' => $room->sessions->map(fn ($session) => [
                        'id' => $session->id,
                        'title' => $session->title,
                        'description' => $session->description,
                        'speaker' => $session->speaker,
                        'start' => $session->start,
                        'end' => $session->end,
                        'type' => $session->type,
                        'cost' => $session->cost !== null ? (float) $session->cost : null,
                    ])->values(),
                ])->values(),
            ])->values(),
            'tickets' => $event->tickets->map(fn ($ticket) => [
                'id' => $ticket->id,
                'name' => $ticket->name,
                'description' => $ticket->description,
                'cost' => (float) $ticket->cost,
                'available' => $ticket->available,
            ])->values(),
        ];
    }
}
