<?php

namespace App\Services\Api;

use App\Models\Attendee;
use App\Models\Event;
use App\Models\EventTicket;
use App\Models\Organizer;
use App\Models\Registration;
use App\Models\Session;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class RegistrationApiService
{
    public function getAttendeeRegistrations(Attendee $attendee): array
    {
        return Registration::where('attendee_id', $attendee->id)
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
            })
            ->values()
            ->all();
    }

    public function registerAttendee(Attendee $attendee, string $organizerSlug, string $eventSlug, array $data): void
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

        $alreadyRegistered = Registration::where('attendee_id', $attendee->id)
            ->whereHas('ticket', fn ($q) => $q->where('event_id', $event->id))
            ->exists();

        if ($alreadyRegistered) {
            throw new RuntimeException('User already registered', 401);
        }

        $ticket = EventTicket::where('id', (int) $data['ticket_id'])
            ->where('event_id', $event->id)
            ->withCount('registrations')
            ->first();

        if (!$ticket || !$ticket->available) {
            throw new RuntimeException('Ticket is no longer available', 401);
        }

        $sessionIds = $data['session_ids'] ?? [];
        $validSessionIds = !empty($sessionIds)
            ? Session::whereIn('id', $sessionIds)
                ->whereHas('room.channel', fn ($q) => $q->where('event_id', $event->id))
                ->pluck('id')
                ->all()
            : [];

        DB::transaction(function () use ($attendee, $ticket, $validSessionIds) {
            $registration = Registration::create([
                'attendee_id' => $attendee->id,
                'ticket_id' => $ticket->id,
                'registration_time' => now()->format('Y-m-d H:i:s'),
            ]);

            if (!empty($validSessionIds)) {
                $registration->sessions()->sync($validSessionIds);
            }
        });
    }
}
