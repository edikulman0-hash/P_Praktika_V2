<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\EventController;
use App\Http\Controllers\Api\RatingController;
use App\Http\Controllers\Api\RegistrationController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    // Public endpoints
    Route::get('/events', [EventController::class, 'index']);
    Route::get('/organizers/{organizer_slug}/events/{event_slug}', [EventController::class, 'show']);

    // Auth
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/logout', [AuthController::class, 'logout'])->middleware('attendee.auth');

    // Protected attendee endpoints
    Route::middleware('attendee.auth')->group(function () {
        Route::post('/organizers/{organizer_slug}/events/{event_slug}/registration', [RegistrationController::class, 'store']);
        Route::get('/registrations', [RegistrationController::class, 'index']);

        // Ratings
        Route::post('/organizers/{organizer_slug}/events/{event_slug}/rating', [RatingController::class, 'rateEvent']);
        Route::post('/sessions/{session}/rating', [RatingController::class, 'rateSession']);
    });
});
