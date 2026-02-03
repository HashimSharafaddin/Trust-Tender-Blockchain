<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    /**
     * Display the admin profile page.
     */
    public function index()
    {
        $admin = Auth::guard('admin')->user()->load('role');
        
        return view('admin-views.pages.profile.index', [
            'title' => translate('profile'),
            'admin' => $admin
        ]);
    }

    /**
     * Update the admin password.
     */
    public function updatePassword(Request $request)
    {
        $admin = Auth::guard('admin')->user();

        $validated = $request->validate([
            'current_password' => 'required',
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        // Verify current password
        if (!Hash::check($validated['current_password'], $admin->password)) {
            return redirect()->back()->withErrors(['current_password' => translate('current_password_incorrect')]);
        }

        // Update password
        $admin->update([
            'password' => Hash::make($validated['password']),
        ]);

        return redirect()->back()->with('success', translate('password_updated_successfully'));
    }
}

