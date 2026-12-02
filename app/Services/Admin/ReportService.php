<?php

namespace App\Services\Admin;

use App\Models\Event;
use App\Models\Session;

class ReportService
{
    public function getRoomCapacityChartData(Event $event): array
    {
        $totalEventRegistrations = $event->registrations()->count();

        $sessions = Session::whereHas('room.channel', fn ($q) => $q->where('event_id', $event->id))
            ->with('room')
            ->withCount('registrations')
            ->orderBy('start', 'asc')
            ->get();

        $labels = [];
        $attendeesData = [];
        $capacityData = [];

        foreach ($sessions as $session) {
            $labels[] = $session->title;
            $capacityData[] = (int) $session->room->capacity;
            $attendeesData[] = $session->type === 'workshop'
                ? (int) $session->registrations_count
                : (int) $totalEventRegistrations;
        }

        return compact('labels', 'attendeesData', 'capacityData');
    }
}
