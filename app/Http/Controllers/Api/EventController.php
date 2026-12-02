<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Organizer;
use Illuminate\Http\JsonResponse;

class EventController extends Controller
{
    public function index(): JsonResponse
    {
        $events = Event::with('organizer')
            ->orderBy('date', 'asc')
            ->get()
            ->map(function (Event $event) {
                return [
                    'id' => $event->id,
                    'name' => $event->name,
                    'slug' => $event->slug,
                    'date' => $event->date,
                    'organizer' => [
                        'id' => $event->organizer->id,
                        'name' => $event->organizer->name,
                        'slug' => $event->organizer->slug,
                    ],
                ];
            });

        return response()->json(['events' => $events], 200);
    }

    public function show(string $organizerSlug, string $eventSlug): JsonResponse
    {
        $organizer = Organizer::where('slug', $organizerSlug)->first();
        if (!$organizer) {
            return response()->json(['message' => 'Organizer not found'], 404);
        }

        $event = Event::where('organizer_id', $organizer->id)
            ->where('slug', $eventSlug)
            ->with([
                'channels.rooms.sessions',
                'tickets' => function ($query) {
                    $query->withCount('registrations');
                },
            ])
            ->first();

        if (!$event) {
            return response()->json(['message' => 'Event not found'], 404);
        }

        $channels = $event->channels->map(function ($channel) {
            return [
                'id' => $channel->id,
                'name' => $channel->name,
                'rooms' => $channel->rooms->map(function ($room) {
                    return [
                        'id' => $room->id,
                        'name' => $room->name,
                        'sessions' => $room->sessions->map(function ($session) {
                            return [
                                'id' => $session->id,
                                'title' => $session->title,
                                'description' => $session->description,
                                'speaker' => $session->speaker,
                                'start' => $session->start,
                                'end' => $session->end,
                                'type' => $session->type,
                                'cost' => $session->cost !== null ? (float) $session->cost : null,
                            ];
                        })->values(),
                    ];
                })->values(),
            ];
        })->values();

        $tickets = $event->tickets->map(function ($ticket) {
            return [
                'id' => $ticket->id,
                'name' => $ticket->name,
                'description' => $ticket->description,
                'cost' => (float) $ticket->cost,
                'available' => $ticket->available,
            ];
        })->values();

        return response()->json([
            'id' => $event->id,
            'name' => $event->name,
            'slug' => $event->slug,
            'date' => $event->date,
            'channels' => $channels,
            'tickets' => $tickets,
        ], 200);
    }
}
