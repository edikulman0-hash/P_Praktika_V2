<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreEventRequest;
use App\Http\Requests\Admin\UpdateEventRequest;
use App\Models\Event;
use App\Services\Admin\EventService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class EventController extends Controller
{
    public function __construct(
        private readonly EventService $eventService
    ) {}

    public function index(): View
    {
        $events = $this->eventService->getOrganizerEvents(Auth::guard('organizer')->user());

        return view('admin.events.index', compact('events'));
    }

    public function create(): View
    {
        return view('admin.events.create');
    }

    public function store(StoreEventRequest $request): RedirectResponse
    {
        $event = $this->eventService->createEvent(
            Auth::guard('organizer')->user(),
            $request->validated()
        );

        return redirect()
            ->route('admin.events.show', $event)
            ->with('success', 'Event successfully created');
    }

    public function show(Event $event): View
    {
        Gate::forUser(Auth::guard('organizer')->user())->authorize('manage', $event);

        return view('admin.events.detail', $this->eventService->getEventDetails($event));
    }

    public function edit(Event $event): View
    {
        Gate::forUser(Auth::guard('organizer')->user())->authorize('manage', $event);

        return view('admin.events.edit', compact('event'));
    }

    public function update(UpdateEventRequest $request, Event $event): RedirectResponse
    {
        $this->eventService->updateEvent($event, $request->validated());

        return redirect()
            ->route('admin.events.show', $event)
            ->with('success', 'Event successfully updated');
    }
}
