<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class VerifyClient
{
    /**
     * Handle an incoming request.
     * Allow access to dashboard for unverified users (to show pending message)
     * Block access to other routes if not verified
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('client')->user();

        if ($user && $user->verification_status == 0) {
            // Allow access to dashboard only (to show pending approval message)
            if ($request->routeIs('client.dashboard')) {
                return $next($request);
            }

            // Redirect to dashboard for other routes
            return redirect()->route('client.dashboard')->with('warning', 'Your account is pending approval. Please wait for admin verification.');
        }

        return $next($request);
    }
}
