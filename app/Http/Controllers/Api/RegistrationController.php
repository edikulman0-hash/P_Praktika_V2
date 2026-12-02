<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreRegistrationRequest;
use App\Services\Api\RegistrationApiService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class RegistrationController extends Controller
{
    public function __construct(
        private readonly RegistrationApiService $registrationApiService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $registrations = $this->registrationApiService->getAttendeeRegistrations(
            $request->attributes->get('attendee')
        );

        return response()->json(['registrations' => $registrations], 200);
    }

    public function store(StoreRegistrationRequest $request, string $organizerSlug, string $eventSlug): JsonResponse
    {
        try {
            $this->registrationApiService->registerAttendee(
                $request->attributes->get('attendee'),
                $organizerSlug,
                $eventSlug,
                $request->validated()
            );

            return response()->json(['message' => 'Registration successful'], 200);
        } catch (ModelNotFoundException $e) {
            return response()->json(['message' => $e->getMessage()], 404);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getCode() ?: 401);
        }
    }
}
