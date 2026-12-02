<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreRoomRequest;
use App\Models\Event;
use App\Models\Room;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class RoomController extends Controller
{
    public function create(Event $event): View
    {
        Gate::forUser(Auth::guard('organizer')->user())->authorize('manage', $event);
        $channels = $event->channels;

        return view('admin.rooms.create', compact('event', 'channels'));
    }

    public function store(StoreRoomRequest $request, Event $event): RedirectResponse
    {
        $validated = $request->validated();

        Room::create([
            'channel_id' => (int) $validated['channel'],
            'name' => $validated['name'],
            'capacity' => (int) $validated['capacity'],
        ]);

        return redirect()
            ->route('admin.events.show', $event)
            ->with('success', 'Room successfully created');
    }
}
