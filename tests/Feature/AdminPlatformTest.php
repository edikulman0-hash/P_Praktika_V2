<?php

use App\Models\Channel;
use App\Models\Event;
use App\Models\Organizer;
use App\Models\Room;
use App\Models\Session;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    $this->organizer = Organizer::create([
        'name' => 'Demo Organizer 1',
        'slug' => 'demo1',
        'email' => 'demo1@worldskills.org',
        'password_hash' => Hash::make('demopass1'),
    ]);

    $this->otherOrganizer = Organizer::create([
        'name' => 'Demo Organizer 2',
        'slug' => 'demo2',
        'email' => 'demo2@worldskills.org',
        'password_hash' => Hash::make('demopass2'),
    ]);
});

test('organizer can login with valid credentials and cannot with invalid', function () {
    $this->post('/login', [
        'email' => 'demo1@worldskills.org',
        'password' => 'wrongpass',
    ])->assertRedirect('/')->assertSessionHas('error', 'Email or password not correct');

    $this->post('/login', [
        'email' => 'demo1@worldskills.org',
        'password' => 'demopass1',
    ])->assertRedirect(route('admin.events.index'));

    $this->assertAuthenticatedAs($this->organizer, 'organizer');
});

test('organizer sees only own events and gets 403 for foreign event', function () {
    $ownEvent = Event::create([
        'organizer_id' => $this->organizer->id,
        'name' => 'Own Conference',
        'slug' => 'own-conf',
        'date' => '2026-12-10',
    ]);

    $foreignEvent = Event::create([
        'organizer_id' => $this->otherOrganizer->id,
        'name' => 'Foreign Conference',
        'slug' => 'foreign-conf',
        'date' => '2026-12-11',
    ]);

    $this->actingAs($this->organizer, 'organizer')
        ->get(route('admin.events.index'))
        ->assertOk()
        ->assertSee('Own Conference')
        ->assertDontSee('Foreign Conference');

    $this->actingAs($this->organizer, 'organizer')
        ->get(route('admin.events.show', $foreignEvent))
        ->assertForbidden();
});

test('organizer can create event and slug validation prevents duplicates', function () {
    $this->actingAs($this->organizer, 'organizer')
        ->post(route('admin.events.store'), [
            'name' => 'WorldSkills Kazan',
            'slug' => 'ws-kazan',
            'date' => '2026-12-15',
        ])
        ->assertSessionHas('success', 'Event successfully created');

    $this->assertDatabaseHas('events', [
        'organizer_id' => $this->organizer->id,
        'slug' => 'ws-kazan',
    ]);

    $this->actingAs($this->organizer, 'organizer')
        ->post(route('admin.events.store'), [
            'name' => 'Duplicate Slug Event',
            'slug' => 'ws-kazan',
            'date' => '2026-12-16',
        ])
        ->assertSessionHasErrors(['slug']);
});

test('session creation prevents room booking time conflicts and room capacity report renders', function () {
    $event = Event::create([
        'organizer_id' => $this->organizer->id,
        'name' => 'Tech Summit',
        'slug' => 'tech-summit',
        'date' => '2026-12-20',
    ]);

    $channel = Channel::create(['event_id' => $event->id, 'name' => 'Main Track']);
    $room = Room::create(['channel_id' => $channel->id, 'name' => 'Hall A', 'capacity' => 100]);

    $this->actingAs($this->organizer, 'organizer')
        ->post(route('admin.sessions.store', $event), [
            'type' => 'talk',
            'title' => 'Opening Keynote',
            'speaker' => 'John Doe',
            'room' => $room->id,
            'start' => '2026-12-20 10:00',
            'end' => '2026-12-20 11:30',
            'description' => 'Welcome speech',
        ])
        ->assertSessionHas('success', 'Session successfully created');

    $this->actingAs($this->organizer, 'organizer')
        ->post(route('admin.sessions.store', $event), [
            'type' => 'workshop',
            'title' => 'Overlapping Workshop',
            'speaker' => 'Jane Smith',
            'room' => $room->id,
            'cost' => 50,
            'start' => '2026-12-20 11:00',
            'end' => '2026-12-20 12:00',
            'description' => 'Conflict session',
        ])
        ->assertSessionHasErrors(['room']);

    $this->actingAs($this->organizer, 'organizer')
        ->get(route('admin.reports.index', $event))
        ->assertOk()
        ->assertSee('Room Capacity')
        ->assertSee('Opening Keynote');
});
