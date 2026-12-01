<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Room;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RoomController extends Controller
{
    private function authorizeEvent(Event $event): void
    {
        if ((int) $event->organizer_id !== (int) Auth::guard('organizer')->id()) {
            abort(403, 'Access denied');
        }
    }

    public function create(Event $event): View
    {
        $this->authorizeEvent($event);
        $channels = $event->channels;

        return view('admin.rooms.create', compact('event', 'channels'));
    }

    public function store(Request $request, Event $event): RedirectResponse
    {
        $this->authorizeEvent($event);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:45'],
            'channel' => [
                'required',
                Rule::exists('channels', 'id')->where('event_id', $event->id),
            ],
            'capacity' => ['required', 'integer', 'min:1'],
        ], [
            'name.required' => 'Name is required.',
            'channel.required' => 'Channel is required.',
            'capacity.required' => 'Capacity is required.',
        ]);

        Room::create([
            'channel_id' => $validated['channel'],
            'name' => $validated['name'],
            'capacity' => (int) $validated['capacity'],
        ]);

        return redirect()
            ->route('admin.events.show', $event)
            ->with('success', 'Room successfully created');
    }
}
