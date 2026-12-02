<?php

namespace App\Services\Api;

use App\Models\Attendee;
use App\Models\Event;
use App\Models\EventRating;
use App\Models\Organizer;
use App\Models\Registration;
use App\Models\Session;
use App\Models\SessionRating;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use RuntimeException;

class RatingApiService
{
    public function rateEvent(Attendee $attendee, string $organizerSlug, string $eventSlug, array $data): void
    {
        $organizer = Organizer::where('slug', $organizerSlug)->first();
        if (!$organizer) {
            throw new ModelNotFoundException('Organizer not found');
        }

        $event = Event::where('organizer_id', $organizer->id)
            ->where('slug', $eventSlug)
            ->first();

        if (!$event) {
            throw new ModelNotFoundException('Event not found');
        }

        $this->ensureAttendeeRegisteredForEvent($attendee, $event->id);

        EventRating::updateOrCreate(
            ['attendee_id' => $attendee->id, 'event_id' => $event->id],
            [
                'rating' => (int) $data['rating'],
                'comment' => $data['comment'] ?? null,
                'created_at' => now()->format('Y-m-d H:i:s'),
            ]
        );
    }

    public function rateSession(Attendee $attendee, Session $session, array $data): void
    {
        $session->loadMissing('room.channel');
        $this->ensureAttendeeRegisteredForEvent($attendee, $session->room->channel->event_id);

        SessionRating::updateOrCreate(
            ['attendee_id' => $attendee->id, 'session_id' => $session->id],
            [
                'rating' => (int) $data['rating'],
                'created_at' => now()->format('Y-m-d H:i:s'),
            ]
        );
    }

    private function ensureAttendeeRegisteredForEvent(Attendee $attendee, int $eventId): void
    {
        $isRegistered = Registration::where('attendee_id', $attendee->id)
            ->whereHas('ticket', fn ($q) => $q->where('event_id', $eventId))
            ->exists();

        if (!$isRegistered) {
            throw new RuntimeException('User is not registered for this event', 403);
        }
    }
}
