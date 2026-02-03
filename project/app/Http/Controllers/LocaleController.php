<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Session;

class LocaleController extends Controller
{
    /**
     * Switch the application locale
     */
    public function switchLocale(Request $request, string $locale)
    {
        // Validate locale
        if (!in_array($locale, ['en', 'ar'])) {
            return redirect()->back()->with('error', 'Invalid locale');
        }

        // Set locale in session
        Session::put('locale', $locale);
        
        // Set locale for current request
        App::setLocale($locale);

        return redirect()->back();
    }
}

