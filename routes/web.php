<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\ChannelController;
use App\Http\Controllers\Admin\EventController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\RoomController;
use App\Http\Controllers\Admin\SessionController;
use App\Http\Controllers\Admin\TicketController;
use Illuminate\Support\Facades\Route;

Route::get('/', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.submit');

Route::middleware(['auth:organizer', 'prevent.back'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/events', [EventController::class, 'index'])->name('admin.events.index');
    Route::get('/events/create', [EventController::class, 'create'])->name('admin.events.create');
    Route::post('/events', [EventController::class, 'store'])->name('admin.events.store');
    Route::get('/events/{event}', [EventController::class, 'show'])->name('admin.events.show');
    Route::get('/events/{event}/edit', [EventController::class, 'edit'])->name('admin.events.edit');
    Route::put('/events/{event}', [EventController::class, 'update'])->name('admin.events.update');

    // Tickets
    Route::get('/events/{event}/tickets/create', [TicketController::class, 'create'])->name('admin.tickets.create');
    Route::post('/events/{event}/tickets', [TicketController::class, 'store'])->name('admin.tickets.store');

    // Channels
    Route::get('/events/{event}/channels/create', [ChannelController::class, 'create'])->name('admin.channels.create');
    Route::post('/events/{event}/channels', [ChannelController::class, 'store'])->name('admin.channels.store');

    // Rooms
    Route::get('/events/{event}/rooms/create', [RoomController::class, 'create'])->name('admin.rooms.create');
    Route::post('/events/{event}/rooms', [RoomController::class, 'store'])->name('admin.rooms.store');

    // Sessions
    Route::get('/events/{event}/sessions/create', [SessionController::class, 'create'])->name('admin.sessions.create');
    Route::post('/events/{event}/sessions', [SessionController::class, 'store'])->name('admin.sessions.store');
    Route::get('/events/{event}/sessions/{session}/edit', [SessionController::class, 'edit'])->name('admin.sessions.edit');
    Route::put('/events/{event}/sessions/{session}', [SessionController::class, 'update'])->name('admin.sessions.update');

    // Reports
    Route::get('/events/{event}/reports', [ReportController::class, 'index'])->name('admin.reports.index');
});
