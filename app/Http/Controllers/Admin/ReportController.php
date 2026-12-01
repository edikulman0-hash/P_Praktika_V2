<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Session;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(Event $event): View
    {
        if ((int) $event->organizer_id !== (int) Auth::guard('organizer')->id()) {
            abort(403, 'Access denied');
        }

        $totalEventRegistrations = $event->registrations()->count();

        $sessions = Session::whereHas('room.channel', function ($query) use ($event) {
            $query->where('event_id', $event->id);
        })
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

        return view('admin.reports.index', compact(
            'event',
            'labels',
            'attendeesData',
            'capacityData'
        ));
    }
}
