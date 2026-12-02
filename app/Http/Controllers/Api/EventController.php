<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Api\EventApiService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;

class EventController extends Controller
{
    public function __construct(
        private readonly EventApiService $eventApiService
    ) {}

    public function index(): JsonResponse
    {
        return response()->json([
            'events' => $this->eventApiService->getAllEvents(),
        ], 200);
    }

    public function show(string $organizerSlug, string $eventSlug): JsonResponse
    {
        try {
            $eventData = $this->eventApiService->getEventDetails($organizerSlug, $eventSlug);

            return response()->json($eventData, 200);
        } catch (ModelNotFoundException $e) {
            return response()->json(['message' => $e->getMessage()], 404);
        }
    }
}
