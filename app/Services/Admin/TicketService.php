<?php

namespace App\Services\Admin;

use App\Models\Event;
use App\Models\EventTicket;

class TicketService
{
    public function createTicket(Event $event, array $data): EventTicket
    {
        $validityType = $data['special_validity'] ?? null;
        $specialValidity = null;

        if ($validityType === 'amount') {
            $specialValidity = json_encode([
                'type' => 'amount',
                'amount' => (int) $data['amount'],
            ]);
        } elseif ($validityType === 'date') {
            $specialValidity = json_encode([
                'type' => 'date',
                'date' => $data['valid_until'],
            ]);
        }

        return EventTicket::create([
            'event_id' => $event->id,
            'name' => $data['name'],
            'cost' => $data['cost'],
            'special_validity' => $specialValidity,
        ]);
    }
}
