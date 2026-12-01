<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Session;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EventController extends Controller
{
    private function authorizeEvent(Event $event): void
    {
        if ((int) $event->organizer_id !== (int) Auth::guard('organizer')->id()) {
            abort(403, 'Access denied');
        }
    }

    public function index(): View
    {
        $organizer = Auth::guard('organizer')->user();

        $events = $organizer->events()
            ->withCount('registrations')
            ->orderBy('date', 'asc')
            ->get();

        return view('admin.events.index', compact('events'));
    }

    public function create(): View
    {
        return view('admin.events.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $organizerId = Auth::guard('organizer')->id();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:45'],
            'slug' => [
                'required',
                'string',
                'max:45',
                'regex:/^[a-z0-9-]+$/',
                Rule::unique('events', 'slug')->where('organizer_id', $organizerId),
            ],
            'date' => ['required', 'date_format:Y-m-d'],
        ], [
            'name.required' => 'Name is required.',
            'slug.required' => "Slug must not be empty and only contain a-z, 0-9 and '-'",
            'slug.regex' => "Slug must not be empty and only contain a-z, 0-9 and '-'",
            'slug.unique' => 'Slug is already used',
            'date.required' => 'Date is required.',
            'date.date_format' => 'Date must be in yyyy-mm-dd format.',
        ]);

        $event = Event::create([
            'organizer_id' => $organizerId,
            'name' => $validated['name'],
            'slug' => $validated['slug'],
            'date' => $validated['date'],
        ]);

        return redirect()
            ->route('admin.events.show', $event)
            ->with('success', 'Event successfully created');
    }

    public function show(Event $event): View
    {
        $this->authorizeEvent($event);

        $event->load([
            'tickets',
            'channels' => function ($query) {
                $query->withCount(['sessions', 'rooms'])->with('rooms');
            },
        ]);

        $sessions = Session::whereHas('room.channel', function ($query) use ($event) {
            $query->where('event_id', $event->id);
        })->with('room.channel')->orderBy('start', 'asc')->get();

        $rooms = $event->channels->flatMap->rooms;

        return view('admin.events.detail', compact('event', 'sessions', 'rooms'));
    }

    public function edit(Event $event): View
    {
        $this->authorizeEvent($event);

        return view('admin.events.edit', compact('event'));
    }

    public function update(Request $request, Event $event): RedirectResponse
    {
        $this->authorizeEvent($event);
        $organizerId = Auth::guard('organizer')->id();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:45'],
            'slug' => [
                'required',
                'string',
                'max:45',
                'regex:/^[a-z0-9-]+$/',
                Rule::unique('events', 'slug')
                    ->where('organizer_id', $organizerId)
                    ->ignore($event->id),
            ],
            'date' => ['required', 'date_format:Y-m-d'],
        ], [
            'name.required' => 'Name is required.',
            'slug.required' => "Slug must not be empty and only contain a-z, 0-9 and '-'",
            'slug.regex' => "Slug must not be empty and only contain a-z, 0-9 and '-'",
            'slug.unique' => 'Slug is already used',
            'date.required' => 'Date is required.',
            'date.date_format' => 'Date must be in yyyy-mm-dd format.',
        ]);

        $event->update($validated);

        return redirect()
            ->route('admin.events.show', $event)
            ->with('success', 'Event successfully updated');
    }
}
