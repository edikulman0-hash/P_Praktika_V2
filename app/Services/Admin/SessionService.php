<?php

namespace App\Services\Admin;

use App\Models\Event;
use App\Models\Room;
use App\Models\Session;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

class SessionService
{
    public function getEventRooms(Event $event): Collection
    {
        return Room::whereHas('channel', fn ($q) => $q->where('event_id', $event->id))
            ->with('channel')
            ->get();
    }

    public function createSession(array $data): Session
    {
        [$startFormatted, $endFormatted] = $this->parseAndValidateTimeSlot(
            (int) $data['room'],
            $data['start'],
            $data['end']
        );

        return Session::create([
            'room_id' => (int) $data['room'],
            'title' => $data['title'],
            'description' => $data['description'],
            'speaker' => $data['speaker'],
            'start' => $startFormatted,
            'end' => $endFormatted,
            'type' => $data['type'],
            'cost' => $data['type'] === 'workshop' ? ($data['cost'] ?? 0) : null,
        ]);
    }

    public function updateSession(Session $session, array $data): Session
    {
        [$startFormatted, $endFormatted] = $this->parseAndValidateTimeSlot(
            (int) $data['room'],
            $data['start'],
            $data['end'],
            $session->id
        );

        $session->update([
            'room_id' => (int) $data['room'],
            'title' => $data['title'],
            'description' => $data['description'],
            'speaker' => $data['speaker'],
            'start' => $startFormatted,
            'end' => $endFormatted,
            'type' => $data['type'],
            'cost' => $data['type'] === 'workshop' ? ($data['cost'] ?? 0) : null,
        ]);

        return $session;
    }

    private function parseAndValidateTimeSlot(int $roomId, string $start, string $end, ?int $ignoreSessionId = null): array
    {
        $startFormatted = Carbon::createFromFormat('Y-m-d H:i', $start)->format('Y-m-d H:i:s');
        $endFormatted = Carbon::createFromFormat('Y-m-d H:i', $end)->format('Y-m-d H:i:s');

        $conflictExists = Session::where('room_id', $roomId)
            ->where('start', '<', $endFormatted)
            ->where('end', '>', $startFormatted)
            ->when($ignoreSessionId !== null, fn ($q) => $q->where('id', '!=', $ignoreSessionId))
            ->exists();

        if ($conflictExists) {
            throw ValidationException::withMessages([
                'room' => ['Room already booked during this time'],
            ]);
        }

        return [$startFormatted, $endFormatted];
    }
}
