<?php

namespace App\Http\Middleware;

use App\Enums\Status;
use App\Models\ApplicationPartner;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureApplicationPartner
{
    /**
     * Ensure the authenticated Sanctum principal is an active ApplicationPartner.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof ApplicationPartner || (int) $user->status !== Status::Active->value) {
            return response()->json([
                'status' => Status::InActive->value,
                'message' => 'Token Expired or Invalid (Please Login)',
            ], 401);
        }

        return $next($request);
    }
}
