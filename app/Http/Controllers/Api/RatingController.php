<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\RateEventRequest;
use App\Http\Requests\Api\RateSessionRequest;
use App\Models\Session;
use App\Services\Api\RatingApiService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use RuntimeException;

class RatingController extends Controller
{
    public function __construct(
        private readonly RatingApiService $ratingApiService
    ) {}

    public function rateEvent(RateEventRequest $request, string $organizerSlug, string $eventSlug): JsonResponse
    {
        try {
            $this->ratingApiService->rateEvent(
                $request->attributes->get('attendee'),
                $organizerSlug,
                $eventSlug,
                $request->validated()
            );

            return response()->json(['message' => 'Event rating saved'], 200);
        } catch (ModelNotFoundException $e) {
            return response()->json(['message' => $e->getMessage()], 404);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getCode() ?: 403);
        }
    }

    public function rateSession(RateSessionRequest $request, Session $session): JsonResponse
    {
        try {
            $this->ratingApiService->rateSession(
                $request->attributes->get('attendee'),
                $session,
                $request->validated()
            );

            return response()->json(['message' => 'Session rating saved'], 200);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getCode() ?: 403);
        }
    }
}
