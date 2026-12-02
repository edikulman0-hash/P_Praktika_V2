<?php

use App\Models\Attendee;
use App\Models\Channel;
use App\Models\Event;
use App\Models\EventTicket;
use App\Models\Organizer;
use App\Models\Room;
use App\Models\Session;

beforeEach(function () {
    $this->organizer = Organizer::create([
        'name' => 'Demo Organizer 1',
        'slug' => 'demo1',
        'email' => 'demo1@worldskills.org',
        'password_hash' => 'hash',
    ]);

    $this->event = Event::create([
        'organizer_id' => $this->organizer->id,
        'name' => 'WorldSkills Conference',
        'slug' => 'wsc-2026',
        'date' => '2026-12-25',
    ]);

    $channel = Channel::create(['event_id' => $this->event->id, 'name' => 'Dev']);
    $room = Room::create(['channel_id' => $channel->id, 'name' => 'Room 1', 'capacity' => 50]);

    $this->workshop = Session::create([
        'room_id' => $room->id,
        'title' => 'Laravel Deep Dive',
        'description' => 'Hands-on workshop',
        'speaker' => 'Taylor',
        'start' => '2026-12-25 10:00:00',
        'end' => '2026-12-25 12:00:00',
        'type' => 'workshop',
        'cost' => 100,
    ]);

    $this->ticket = EventTicket::create([
        'event_id' => $this->event->id,
        'name' => 'Standard Pass',
        'cost' => 200,
        'special_validity' => json_encode(['type' => 'amount', 'amount' => 1]),
    ]);

    $this->attendee = Attendee::create([
        'firstname' => 'Ivan',
        'lastname' => 'Petrov',
        'username' => 'ipetrov',
        'email' => 'ivan@example.com',
        'registration_code' => 'ABC123',
    ]);
});

test('public api returns events list and event details with ticket availability', function () {
    $this->getJson('/api/v1/events')
        ->assertOk()
        ->assertJsonPath('events.0.slug', 'wsc-2026')
        ->assertJsonPath('events.0.organizer.slug', 'demo1');

    $this->getJson('/api/v1/organizers/demo1/events/wsc-2026')
        ->assertOk()
        ->assertJsonPath('name', 'WorldSkills Conference')
        ->assertJsonPath('tickets.0.available', true);
});

test('attendee can login, register for event, view registrations, and logout', function () {
    $loginResponse = $this->postJson('/api/v1/login', [
        'lastname' => 'Petrov',
        'registration_code' => 'ABC123',
    ])->assertOk();

    $token = $loginResponse->json('token');
    expect($token)->toBe(md5('ipetrov'));

    // Register for event with workshop
    $this->postJson("/api/v1/organizers/demo1/events/wsc-2026/registration?token={$token}", [
        'ticket_id' => $this->ticket->id,
        'session_ids' => [$this->workshop->id],
    ])
        ->assertOk()
        ->assertJson(['message' => 'Registration successful']);

    // Duplicate registration is rejected
    $this->postJson("/api/v1/organizers/demo1/events/wsc-2026/registration?token={$token}", [
        'ticket_id' => $this->ticket->id,
    ])
        ->assertStatus(401)
        ->assertJson(['message' => 'User already registered']);

    // Ticket with amount=1 is now sold out
    $this->getJson('/api/v1/organizers/demo1/events/wsc-2026')
        ->assertOk()
        ->assertJsonPath('tickets.0.available', false);

    // Get attendee registrations
    $this->getJson("/api/v1/registrations?token={$token}")
        ->assertOk()
        ->assertJsonPath('registrations.0.event.slug', 'wsc-2026')
        ->assertJsonPath('registrations.0.session_ids.0', $this->workshop->id);

    // Logout invalidates token
    $this->postJson("/api/v1/logout?token={$token}")
        ->assertOk()
        ->assertJson(['message' => 'Logout success']);

    $this->getJson("/api/v1/registrations?token={$token}")
        ->assertStatus(401)
        ->assertJson(['message' => 'Invalid token']);
});
