<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreTicketRequest;
use App\Models\Event;
use App\Services\Admin\TicketService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TicketController extends Controller
{
    public function __construct(
        private readonly TicketService $ticketService
    ) {}

    public function create(Event $event): View
    {
        Gate::forUser(Auth::guard('organizer')->user())->authorize('manage', $event);

        return view('admin.tickets.create', compact('event'));
    }

    public function store(StoreTicketRequest $request, Event $event): RedirectResponse
    {
        $this->ticketService->createTicket($event, $request->validated());

        return redirect()
            ->route('admin.events.show', $event)
            ->with('success', 'Ticket successfully created');
    }
}
