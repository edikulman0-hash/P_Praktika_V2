<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attendee;
use App\Models\Event;
use App\Models\EventTicket;
use App\Models\Organizer;
use App\Models\Registration;
use App\Models\Session;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RegistrationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        /** @var Attendee $attendee */
        $attendee = $request->attributes->get('attendee');

        $registrations = Registration::where('attendee_id', $attendee->id)
            ->with(['ticket.event.organizer', 'sessions'])
            ->get()
            ->map(function (Registration $registration) {
                $event = $registration->ticket->event;

                return [
                    'event' => [
                        'id' => $event->id,
                        'name' => $event->name,
                        'slug' => $event->slug,
                        'date' => $event->date,
                        'organizer' => [
                            'id' => $event->organizer->id,
                            'name' => $event->organizer->name,
                            'slug' => $event->organizer->slug,
                        ],
                    ],
                    'session_ids' => $registration->sessions->pluck('id')->map(fn ($id) => (int) $id)->values(),
                ];
            })->values();

        return response()->json(['registrations' => $registrations], 200);
    }

    public function store(Request $request, string $organizerSlug, string $eventSlug): JsonResponse
    {
        /** @var Attendee $attendee */
        $attendee = $request->attributes->get('attendee');

        $organizer = Organizer::where('slug', $organizerSlug)->first();
        if (!$organizer) {
            return response()->json(['message' => 'Organizer not found'], 404);
        }

        $event = Event::where('organizer_id', $organizer->id)
            ->where('slug', $eventSlug)
            ->first();

        if (!$event) {
            return response()->json(['message' => 'Event not found'], 404);
        }

        $alreadyRegistered = Registration::where('attendee_id', $attendee->id)
            ->whereHas('ticket', function ($query) use ($event) {
                $query->where('event_id', $event->id);
            })
            ->exists();

        if ($alreadyRegistered) {
            return response()->json(['message' => 'User already registered'], 401);
        }

        $ticketId = $request->input('ticket_id');
        $ticket = EventTicket::where('id', $ticketId)
            ->where('event_id', $event->id)
            ->withCount('registrations')
            ->first();

        if (!$ticket || !$ticket->available) {
            return response()->json(['message' => 'Ticket is no longer available'], 401);
        }

        $sessionIds = $request->input('session_ids', []);
        if (!is_array($sessionIds)) {
            $sessionIds = [];
        }

        $validSessionIds = [];
        if (!empty($sessionIds)) {
            $validSessionIds = Session::whereIn('id', $sessionIds)
                ->whereHas('room.channel', function ($query) use ($event) {
                    $query->where('event_id', $event->id);
                })
                ->pluck('id')
                ->all();
        }

        $registration = Registration::create([
            'attendee_id' => $attendee->id,
            'ticket_id' => $ticket->id,
            'registration_time' => now()->format('Y-m-d H:i:s'),
        ]);

        if (!empty($validSessionIds)) {
            $registration->sessions()->sync($validSessionIds);
        }

        return response()->json(['message' => 'Registration successful'], 200);
    }
}
