<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    /**
     * Display the client profile page.
     */
    public function index()
    {
        $client = Auth::guard('client')->user();

        return view('client-views.pages.profile.index', [
            'title' => translate('profile'),
            'client' => $client
        ]);
    }

    /**
     * Update the client password.
     */
    public function updatePassword(Request $request)
    {
        $client = Auth::guard('client')->user();

        $validated = $request->validate([
            'current_password' => 'required',
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        if (!Hash::check($validated['current_password'], $client->password)) {
            return redirect()->back()->withErrors(['current_password' => translate('current_password_incorrect')]);
        }

        $client->update([
            'password' => Hash::make($validated['password']),
        ]);

        return redirect()->back()->with('success', translate('password_updated_successfully'));
    }

    /**
     * Update the client logo.
     */
    public function updateLogo(Request $request)
    {
        $client = Auth::guard('client')->user();

        $validated = $request->validate([
            'logo' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        // Check if file is valid
        if (!$request->hasFile('logo') || !$request->file('logo')->isValid()) {
            return redirect()->back()->withErrors(['logo' => translate('invalid_file')]);
        }

        $file = $request->file('logo');

        // Delete old logo if exists
        if ($client->logo && Storage::disk('public')->exists($client->logo)) {
            Storage::disk('public')->delete($client->logo);
        }

        // Upload new logo
        $extension = $file->getClientOriginalExtension();
        if (empty($extension)) {
            // Try to get extension from mime type
            $mimeType = $file->getMimeType();
            if ($mimeType === 'image/jpeg') {
                $extension = 'jpg';
            } elseif ($mimeType === 'image/png') {
                $extension = 'png';
            } elseif ($mimeType === 'image/gif') {
                $extension = 'gif';
            } else {
                $extension = 'jpg'; // Default fallback
            }
        }

        $filename = 'client_' . $client->id . '_' . time() . '_' . uniqid() . '.' . $extension;

        $directory = 'logos/clients';

        // Create directory if it doesn't exist
        $fullPath = Storage::disk('public')->path($directory);
        if (!file_exists($fullPath)) {
            Storage::disk('public')->makeDirectory($directory, 0755, true);
        }

        try {
            // Read file contents and store directly to avoid getRealPath() issues
            $fileContents = file_get_contents($file->getPathname());

            if ($fileContents === false) {
                return redirect()->back()->withErrors(['logo' => translate('file_upload_failed')]);
            }

            $fullPath = $directory . '/' . $filename;
            $stored = Storage::disk('public')->put($fullPath, $fileContents);

            if ($stored) {
                // Update client logo
                $client->update([
                    'logo' => $fullPath,
                ]);

                // Refresh the user model in the session
                $client->refresh();

                return redirect()->back()->with('success', translate('logo_updated_successfully'));
            } else {
                return redirect()->back()->withErrors(['logo' => translate('file_upload_failed')]);
            }
        } catch (\Exception $e) {
            Log::error('Logo upload error: ' . $e->getMessage() . ' | Trace: ' . $e->getTraceAsString());
            return redirect()->back()->withErrors(['logo' => translate('file_upload_failed') . ': ' . $e->getMessage()]);
        }
    }
}

