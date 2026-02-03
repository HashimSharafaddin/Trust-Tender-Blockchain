<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class VerifyContractor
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
        $user = Auth::guard('contractor')->user();

        if ($user && $user->verification_status == 0) {
            // Allow access to dashboard and profile view only (to show pending approval message)
            if ($request->routeIs('contractor.dashboard') || 
                ($request->routeIs('contractor.profile') && $request->isMethod('GET'))) {
                return $next($request);
            }

            // Block all other actions (POST, PUT, DELETE, etc.) and redirect to dashboard
            return redirect()->route('contractor.dashboard')->with('warning', translate('contractor_pending_message'));
        }

        return $next($request);
    }
}
