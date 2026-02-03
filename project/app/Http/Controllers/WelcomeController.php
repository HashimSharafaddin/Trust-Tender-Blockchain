<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class WelcomeController extends Controller{

    /**
     * Show the welcome page
     */
    public function index()
    {
        // Check if user is authenticated in any guard and redirect accordingly
        if (Auth::guard('admin')->check()) {
            return redirect()->route('admin.dashboard');
        }

        if (Auth::guard('client')->check()) {
            return redirect()->route('client.dashboard');
        }

        if (Auth::guard('contractor')->check()) {
            return redirect()->route('contractor.dashboard');
        }

        // If not authenticated, show welcome page
        return view('welcome', ['title' => 'Welcome']);
    }
}
