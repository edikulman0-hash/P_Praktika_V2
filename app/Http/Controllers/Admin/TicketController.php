<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventTicket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class TicketController extends Controller
{
    private function authorizeEvent(Event $event): void
    {
        if ((int) $event->organizer_id !== (int) Auth::guard('organizer')->id()) {
            abort(403, 'Access denied');
        }
    }

    public function create(Event $event): View
    {
        $this->authorizeEvent($event);

        return view('admin.tickets.create', compact('event'));
    }

    public function store(Request $request, Event $event): RedirectResponse
    {
        $this->authorizeEvent($event);

        $rules = [
            'name' => ['required', 'string', 'max:45'],
            'cost' => ['required', 'numeric', 'min:0'],
            'special_validity' => ['nullable', 'in:amount,date'],
        ];

        $validityType = $request->input('special_validity');

        if ($validityType === 'amount') {
            $rules['amount'] = ['required', 'integer', 'min:1'];
        } elseif ($validityType === 'date') {
            $rules['valid_until'] = ['required', 'date_format:Y-m-d H:i'];
        }

        $validated = $request->validate($rules, [
            'name.required' => 'Name is required.',
            'cost.required' => 'Cost is required.',
            'amount.required' => 'Maximum amount is required.',
            'valid_until.required' => 'Valid until date is required.',
            'valid_until.date_format' => 'Date must be in yyyy-mm-dd HH:MM format.',
        ]);

        $specialValidity = null;
        if ($validityType === 'amount') {
            $specialValidity = json_encode([
                'type' => 'amount',
                'amount' => (int) $validated['amount'],
            ]);
        } elseif ($validityType === 'date') {
            $specialValidity = json_encode([
                'type' => 'date',
                'date' => $validated['valid_until'],
            ]);
        }

        EventTicket::create([
            'event_id' => $event->id,
            'name' => $validated['name'],
            'cost' => $validated['cost'],
            'special_validity' => $specialValidity,
        ]);

        return redirect()
            ->route('admin.events.show', $event)
            ->with('success', 'Ticket successfully created');
    }
}
