<?php

namespace App\Http\Controllers\Api;

use App\Enums\Status;
use App\Http\Controllers\Controller;
use App\Models\ApplicationPartner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    // 1. Login ด้วย Application ID & Token (Secret)
    public function login(Request $request)
    {
        $request->validate([
            'app_code' => 'required|string',
            'token' => 'required|string',
        ]);

        $partner = ApplicationPartner::where('application_id', $request->app_code)
            ->where('status', Status::Active->value)
            ->first();

        if (! $partner) {
            return response()->json([
                'status' => Status::InActive->value,
                'message' => 'Invalid credentials',
            ], 401);
        }

        $storedToken = (string) $partner->token;
        $providedToken = (string) $request->token;
        $isHashed = Hash::info($storedToken)['algo'] !== null;
        $isValidToken = $isHashed
            ? Hash::check($providedToken, $storedToken)
            : hash_equals($storedToken, $providedToken);

        if (! $isValidToken) {
            return response()->json([
                'status' => Status::InActive->value,
                'message' => 'Invalid credentials',
            ], 401);
        }

        // ลบเฉพาะ Token ที่หมดอายุแล้ว เพื่อไม่ให้กระทบ session/worker อื่นของ Partner เดียวกัน
        $expiration = config('sanctum.expiration');
        if ($expiration !== null) {
            $partner->tokens()
                ->where('created_at', '<', now()->subMinutes((int) $expiration))
                ->delete();
        }

        $accessToken = $partner->createToken('Partner API Token')->plainTextToken;

        return response()->json([
            'status' => Status::Active->value,
            'message' => 'Login success',
            'application_name' => $partner->application_name,
            'access_token' => $accessToken,
            'token_type' => 'Bearer',
            'expires_in' => $this->formatExpiresIn($expiration),
        ]);
    }

    // 2. Refresh Token
    public function refreshToken(Request $request)
    {
        $partner = $request->user();
        $currentToken = $partner?->currentAccessToken();

        if (! $partner || ! $currentToken) {
            return response()->json([
                'status' => Status::InActive->value,
                'message' => 'Invalid Token',
            ], 401);
        }

        $currentToken->delete();

        $newToken = $partner->createToken('Partner API Token Refreshed')->plainTextToken;

        return response()->json([
            'status' => Status::Active->value,
            'message' => 'Token refreshed',
            'access_token' => $newToken,
            'token_type' => 'Bearer',
            'expires_in' => $this->formatExpiresIn(config('sanctum.expiration')),
        ]);
    }

    // 3. Logout
    public function logout(Request $request)
    {
        $request->user()?->currentAccessToken()?->delete();

        return response()->json(['message' => 'Logged out successfully']);
    }

    // 4. Verify User Login & Issue One-time Temporary Token for SSO Redirect
    public function checkLogin(Request $request)
    {
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
            'profile_id' => 'required|string',
        ]);

        if (Auth::attempt([
            'username' => $request['username'],
            'password' => $request['password'],
            'profile_id' => $request['profile_id'],
            'status' => Status::Active->value,
        ])) {
            $user = Auth::user();
            $plainToken = Str::random(64);
            $expiresInMinutes = 5;

            $user->temporary_token = hash('sha256', $plainToken);
            $user->temporary_token_expires_at = now()->addMinutes($expiresInMinutes);
            $user->save();

            return response()->json([
                'status' => 'success',
                'message' => 'verify successful',
                'access_token' => $plainToken,
                'expires_in' => $expiresInMinutes . ' minutes',
            ]);
        }

        return response()->json([
            'status' => 'error',
            'message' => 'Username หรือ Password ไม่ถูกต้อง',
        ], 401);
    }

    private function formatExpiresIn(mixed $expiration): string
    {
        return $expiration !== null ? $expiration . ' minutes' : 'never';
    }
}
