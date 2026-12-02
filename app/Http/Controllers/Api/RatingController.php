<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attendee;
use App\Models\Event;
use App\Models\EventRating;
use App\Models\Organizer;
use App\Models\Registration;
use App\Models\Session;
use App\Models\SessionRating;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RatingController extends Controller
{
    public function rateEvent(Request $request, string $organizerSlug, string $eventSlug): JsonResponse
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

        $isRegistered = Registration::where('attendee_id', $attendee->id)
            ->whereHas('ticket', function ($query) use ($event) {
                $query->where('event_id', $event->id);
            })
            ->exists();

        if (!$isRegistered) {
            return response()->json(['message' => 'User is not registered for this event'], 403);
        }

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        EventRating::updateOrCreate(
            [
                'attendee_id' => $attendee->id,
                'event_id' => $event->id,
            ],
            [
                'rating' => (int) $validated['rating'],
                'comment' => $validated['comment'] ?? null,
                'created_at' => now()->format('Y-m-d H:i:s'),
            ]
        );

        return response()->json(['message' => 'Event rating saved'], 200);
    }

    public function rateSession(Request $request, Session $session): JsonResponse
    {
        /** @var Attendee $attendee */
        $attendee = $request->attributes->get('attendee');

        $eventId = $session->room->channel->event_id;

        $isRegistered = Registration::where('attendee_id', $attendee->id)
            ->whereHas('ticket', function ($query) use ($eventId) {
                $query->where('event_id', $eventId);
            })
            ->exists();

        if (!$isRegistered) {
            return response()->json(['message' => 'User is not registered for this event'], 403);
        }

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
        ]);

        SessionRating::updateOrCreate(
            [
                'attendee_id' => $attendee->id,
                'session_id' => $session->id,
            ],
            [
                'rating' => (int) $validated['rating'],
                'created_at' => now()->format('Y-m-d H:i:s'),
            ]
        );

        return response()->json(['message' => 'Session rating saved'], 200);
    }
}
