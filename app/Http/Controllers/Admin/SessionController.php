<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Room;
use App\Models\Session;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SessionController extends Controller
{
    private function authorizeEvent(Event $event): void
    {
        if ((int) $event->organizer_id !== (int) Auth::guard('organizer')->id()) {
            abort(403, 'Access denied');
        }
    }

    private function authorizeSession(Event $event, Session $session): void
    {
        $this->authorizeEvent($event);
        if ((int) $session->room->channel->event_id !== (int) $event->id) {
            abort(404);
        }
    }

    private function getEventRooms(Event $event)
    {
        return Room::whereHas('channel', function ($query) use ($event) {
            $query->where('event_id', $event->id);
        })->with('channel')->get();
    }

    private function hasRoomConflict(int $roomId, string $start, string $end, ?int $ignoreSessionId = null): bool
    {
        $query = Session::where('room_id', $roomId)
            ->where('start', '<', $end)
            ->where('end', '>', $start);

        if ($ignoreSessionId !== null) {
            $query->where('id', '!=', $ignoreSessionId);
        }

        return $query->exists();
    }

    public function create(Event $event): View
    {
        $this->authorizeEvent($event);
        $rooms = $this->getEventRooms($event);

        return view('admin.sessions.create', compact('event', 'rooms'));
    }

    public function store(Request $request, Event $event): RedirectResponse
    {
        $this->authorizeEvent($event);
        $rooms = $this->getEventRooms($event);

        $validated = $request->validate([
            'type' => ['required', 'in:talk,workshop'],
            'title' => ['required', 'string', 'max:255'],
            'speaker' => ['required', 'string', 'max:45'],
            'room' => ['required', Rule::in($rooms->pluck('id')->all())],
            'cost' => ['nullable', 'numeric', 'min:0'],
            'start' => ['required', 'date_format:Y-m-d H:i'],
            'end' => ['required', 'date_format:Y-m-d H:i', 'after:start'],
            'description' => ['required', 'string'],
        ], [
            'title.required' => 'Title is required.',
            'speaker.required' => 'Speaker is required.',
            'room.required' => 'Room is required.',
            'start.required' => 'Start time is required.',
            'start.date_format' => 'Start must be in yyyy-mm-dd HH:MM format.',
            'end.required' => 'End time is required.',
            'end.date_format' => 'End must be in yyyy-mm-dd HH:MM format.',
            'end.after' => 'End time must be after start time.',
            'description.required' => 'Description is required.',
        ]);

        $startFormatted = Carbon::createFromFormat('Y-m-d H:i', $validated['start'])->format('Y-m-d H:i:s');
        $endFormatted = Carbon::createFromFormat('Y-m-d H:i', $validated['end'])->format('Y-m-d H:i:s');

        if ($this->hasRoomConflict((int) $validated['room'], $startFormatted, $endFormatted)) {
            return back()
                ->withInput()
                ->withErrors(['room' => 'Room already booked during this time']);
        }

        Session::create([
            'room_id' => (int) $validated['room'],
            'title' => $validated['title'],
            'description' => $validated['description'],
            'speaker' => $validated['speaker'],
            'start' => $startFormatted,
            'end' => $endFormatted,
            'type' => $validated['type'],
            'cost' => $validated['type'] === 'workshop' ? ($validated['cost'] ?? 0) : null,
        ]);

        return redirect()
            ->route('admin.events.show', $event)
            ->with('success', 'Session successfully created');
    }

    public function edit(Event $event, Session $session): View
    {
        $this->authorizeSession($event, $session);
        $rooms = $this->getEventRooms($event);

        return view('admin.sessions.edit', compact('event', 'session', 'rooms'));
    }

    public function update(Request $request, Event $event, Session $session): RedirectResponse
    {
        $this->authorizeSession($event, $session);
        $rooms = $this->getEventRooms($event);

        $validated = $request->validate([
            'type' => ['required', 'in:talk,workshop'],
            'title' => ['required', 'string', 'max:255'],
            'speaker' => ['required', 'string', 'max:45'],
            'room' => ['required', Rule::in($rooms->pluck('id')->all())],
            'cost' => ['nullable', 'numeric', 'min:0'],
            'start' => ['required', 'date_format:Y-m-d H:i'],
            'end' => ['required', 'date_format:Y-m-d H:i', 'after:start'],
            'description' => ['required', 'string'],
        ], [
            'title.required' => 'Title is required.',
            'speaker.required' => 'Speaker is required.',
            'room.required' => 'Room is required.',
            'start.required' => 'Start time is required.',
            'start.date_format' => 'Start must be in yyyy-mm-dd HH:MM format.',
            'end.required' => 'End time is required.',
            'end.date_format' => 'End must be in yyyy-mm-dd HH:MM format.',
            'end.after' => 'End time must be after start time.',
            'description.required' => 'Description is required.',
        ]);

        $startFormatted = Carbon::createFromFormat('Y-m-d H:i', $validated['start'])->format('Y-m-d H:i:s');
        $endFormatted = Carbon::createFromFormat('Y-m-d H:i', $validated['end'])->format('Y-m-d H:i:s');

        if ($this->hasRoomConflict((int) $validated['room'], $startFormatted, $endFormatted, $session->id)) {
            return back()
                ->withInput()
                ->withErrors(['room' => 'Room already booked during this time']);
        }

        $session->update([
            'room_id' => (int) $validated['room'],
            'title' => $validated['title'],
            'description' => $validated['description'],
            'speaker' => $validated['speaker'],
            'start' => $startFormatted,
            'end' => $endFormatted,
            'type' => $validated['type'],
            'cost' => $validated['type'] === 'workshop' ? ($validated['cost'] ?? 0) : null,
        ]);

        return redirect()
            ->route('admin.events.show', $event)
            ->with('success', 'Session successfully updated');
    }
}
