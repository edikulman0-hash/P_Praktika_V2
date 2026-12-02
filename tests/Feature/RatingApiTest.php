<?php

use App\Models\Attendee;
use App\Models\Channel;
use App\Models\Event;
use App\Models\EventTicket;
use App\Models\Organizer;
use App\Models\Registration;
use App\Models\Room;
use App\Models\Session;

test('registered attendee can rate event and session while unregistered gets 403', function () {
    $organizer = Organizer::create([
        'name' => 'Demo 1',
        'slug' => 'demo1',
        'email' => 'demo1@worldskills.org',
        'password_hash' => 'hash',
    ]);

    $event = Event::create([
        'organizer_id' => $organizer->id,
        'name' => 'Rating Conf',
        'slug' => 'rating-conf',
        'date' => '2026-12-28',
    ]);

    $channel = Channel::create(['event_id' => $event->id, 'name' => 'Main']);
    $room = Room::create(['channel_id' => $channel->id, 'name' => 'Room A', 'capacity' => 30]);
    $session = Session::create([
        'room_id' => $room->id,
        'title' => 'API Architecture',
        'description' => 'Clean architecture talk',
        'speaker' => 'Alex',
        'start' => '2026-12-28 09:00:00',
        'end' => '2026-12-28 10:00:00',
        'type' => 'talk',
    ]);

    $ticket = EventTicket::create([
        'event_id' => $event->id,
        'name' => 'Regular',
        'cost' => 100,
    ]);

    $registeredUser = Attendee::create([
        'firstname' => 'Anna',
        'lastname' => 'Smirnova',
        'username' => 'asmirnova',
        'email' => 'anna@example.com',
        'registration_code' => 'REG111',
        'login_token' => md5('asmirnova'),
    ]);

    Registration::create([
        'attendee_id' => $registeredUser->id,
        'ticket_id' => $ticket->id,
        'registration_time' => now()->format('Y-m-d H:i:s'),
    ]);

    $unregisteredUser = Attendee::create([
        'firstname' => 'Oleg',
        'lastname' => 'Volkov',
        'username' => 'ovolkov',
        'email' => 'oleg@example.com',
        'registration_code' => 'UNREG2',
        'login_token' => md5('ovolkov'),
    ]);

    // Unregistered user gets 403
    $this->postJson("/api/v1/organizers/demo1/events/rating-conf/rating?token={$unregisteredUser->login_token}", [
        'rating' => 5,
    ])->assertStatus(403);

    // Registered user rates event and session
    $this->postJson("/api/v1/organizers/demo1/events/rating-conf/rating?token={$registeredUser->login_token}", [
        'rating' => 5,
        'comment' => 'Great organization!',
    ])->assertOk()->assertJson(['message' => 'Event rating saved']);

    $this->postJson("/api/v1/sessions/{$session->id}/rating?token={$registeredUser->login_token}", [
        'rating' => 4,
    ])->assertOk()->assertJson(['message' => 'Session rating saved']);

    $this->assertDatabaseHas('event_ratings', [
        'attendee_id' => $registeredUser->id,
        'event_id' => $event->id,
        'rating' => 5,
    ]);

    $this->assertDatabaseHas('session_ratings', [
        'attendee_id' => $registeredUser->id,
        'session_id' => $session->id,
        'rating' => 4,
    ]);
});
