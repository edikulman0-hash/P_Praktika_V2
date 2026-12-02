<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreChannelRequest;
use App\Models\Channel;
use App\Models\Event;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ChannelController extends Controller
{
    public function create(Event $event): View
    {
        Gate::forUser(Auth::guard('organizer')->user())->authorize('manage', $event);

        return view('admin.channels.create', compact('event'));
    }

    public function store(StoreChannelRequest $request, Event $event): RedirectResponse
    {
        Channel::create([
            'event_id' => $event->id,
            'name' => $request->validated('name'),
        ]);

        return redirect()
            ->route('admin.events.show', $event)
            ->with('success', 'Channel successfully created');
    }
}
