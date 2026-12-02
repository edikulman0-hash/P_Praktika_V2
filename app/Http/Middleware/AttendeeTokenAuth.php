<?php

namespace App\Http\Middleware;

use App\Models\Attendee;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AttendeeTokenAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->query('token') ?: $request->bearerToken();

        if (empty($token) || !is_string($token)) {
            return response()->json(['message' => 'Invalid token'], 401);
        }

        $attendee = Attendee::where('login_token', $token)->first();

        if (!$attendee) {
            return response()->json(['message' => 'Invalid token'], 401);
        }

        $request->attributes->set('attendee', $attendee);

        return $next($request);
    }
}
