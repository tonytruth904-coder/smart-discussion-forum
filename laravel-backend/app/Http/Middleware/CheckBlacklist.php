<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// Enforces 5.1.2 login() rule 3-5: blacklisted accounts are locked out platform-wide
class CheckBlacklist
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->isBlacklisted()) {
            $expiry = optional($user->activeBlacklist)->expiry_date;

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Account blacklisted until '.$expiry,
                    'status' => 'BLACKLISTED',
                    'expiry_date' => $expiry,
                ], 401);
            }

            auth()->logout();

            return redirect()->route('login')->withErrors([
                'email' => 'Account temporarily blacklisted until '.$expiry?->format('d M Y H:i').'.',
            ]);
        }

        return $next($request);
    }
}
