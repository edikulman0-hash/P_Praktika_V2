<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attendee;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $lastname = (string) $request->input('lastname', '');
        $registrationCode = (string) $request->input('registration_code', '');

        $attendee = Attendee::where('lastname', $lastname)
            ->where('registration_code', $registrationCode)
            ->first();

        if (!$attendee) {
            return response()->json(['message' => 'Invalid login'], 401);
        }

        $token = md5($attendee->username);
        $attendee->login_token = $token;
        $attendee->save();

        return response()->json([
            'firstname' => $attendee->firstname,
            'lastname' => $attendee->lastname,
            'username' => $attendee->username,
            'email' => $attendee->email,
            'token' => $token,
        ], 200);
    }

    public function logout(Request $request): JsonResponse
    {
        /** @var Attendee $attendee */
        $attendee = $request->attributes->get('attendee');
        $attendee->login_token = null;
        $attendee->save();

        return response()->json(['message' => 'Logout success'], 200);
    }
}
