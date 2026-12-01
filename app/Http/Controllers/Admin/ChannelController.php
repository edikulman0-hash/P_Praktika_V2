<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Channel;
use App\Models\Event;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ChannelController extends Controller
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

        return view('admin.channels.create', compact('event'));
    }

    public function store(Request $request, Event $event): RedirectResponse
    {
        $this->authorizeEvent($event);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:45'],
        ], [
            'name.required' => 'Name is required.',
        ]);

        Channel::create([
            'event_id' => $event->id,
            'name' => $validated['name'],
        ]);

        return redirect()
            ->route('admin.events.show', $event)
            ->with('success', 'Channel successfully created');
    }
}
