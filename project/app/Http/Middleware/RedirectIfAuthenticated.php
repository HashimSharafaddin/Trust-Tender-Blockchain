<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RedirectIfAuthenticated
{
    /**
     * Handle an incoming request.
     * Check ALL guards and redirect authenticated users to their dashboard
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @param  string|null  ...$guards
     */
    public function handle(Request $request, Closure $next, string ...$guards): Response
    {
        // Check all three guards regardless of what was passed
        $allGuards = ['admin', 'client', 'contractor'];
        
        foreach ($allGuards as $guard) {
            if (Auth::guard($guard)->check()) {
                // Redirect to their respective dashboard
                switch ($guard) {
                    case 'admin':
                        return redirect()->route('admin.dashboard');
                    case 'client':
                        return redirect()->route('client.dashboard');
                    case 'contractor':
                        return redirect()->route('contractor.dashboard');
                }
            }
        }

        return $next($request);
    }
}
