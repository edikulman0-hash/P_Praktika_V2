<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreSessionRequest;
use App\Http\Requests\Admin\UpdateSessionRequest;
use App\Models\Event;
use App\Models\Session;
use App\Services\Admin\SessionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SessionController extends Controller
{
    public function __construct(
        private readonly SessionService $sessionService
    ) {}

    public function create(Event $event): View
    {
        Gate::forUser(Auth::guard('organizer')->user())->authorize('manage', $event);
        $rooms = $this->sessionService->getEventRooms($event);

        return view('admin.sessions.create', compact('event', 'rooms'));
    }

    public function store(StoreSessionRequest $request, Event $event): RedirectResponse
    {
        $this->sessionService->createSession($request->validated());

        return redirect()
            ->route('admin.events.show', $event)
            ->with('success', 'Session successfully created');
    }

    public function edit(Event $event, Session $session): View
    {
        Gate::forUser(Auth::guard('organizer')->user())->authorize('manage', $event);
        abort_if((int) $session->room->channel->event_id !== (int) $event->id, 404);

        $rooms = $this->sessionService->getEventRooms($event);

        return view('admin.sessions.edit', compact('event', 'session', 'rooms'));
    }

    public function update(UpdateSessionRequest $request, Event $event, Session $session): RedirectResponse
    {
        $this->sessionService->updateSession($session, $request->validated());

        return redirect()
            ->route('admin.events.show', $event)
            ->with('success', 'Session successfully updated');
    }
}
