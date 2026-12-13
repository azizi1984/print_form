<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCentralProfile
{
    public const CENTRAL_PROFILE_ID = 'ZZ00';

    /**
     * อนุญาตเฉพาะผู้ใช้งานที่อยู่ใน Profile ส่วนกลาง (ZZ00) เท่านั้น
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $profileId = strtoupper(trim((string) ($user?->profile_id ?? '')));

        if (! $user || $profileId !== self::CENTRAL_PROFILE_ID) {
            $message = 'คุณไม่มีสิทธิ์เข้าใช้งานเมนูนี้ (อนุญาตเฉพาะผู้ใช้งานใน Profile ZZ00 เท่านั้น)';

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'message' => $message,
                ], 403);
            }

            abort(403, $message);
        }

        return $next($request);
    }
}
