<?php

namespace App\Http\Controllers\Contractor;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller{

    public function index()
    {
        $contractor = Auth::guard('contractor')->user();

        return view('contractor-views.pages.profile.index', [
            'title' => translate('profile'),
            'contractor' => $contractor
        ]);
    }

    /**
     * Update the contractor password.
     */
    public function updatePassword(Request $request)
    {
        $contractor = Auth::guard('contractor')->user();

        $validated = $request->validate([
            'current_password' => 'required',
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        // Verify current password
        if (!Hash::check($validated['current_password'], $contractor->password)) {
            return redirect()->back()->withErrors(['current_password' => translate('current_password_incorrect')]);
        }

        // Update password
        $contractor->update(['password' => Hash::make($validated['password']),]);

        return redirect()->back()->with('success', translate('password_updated_successfully'));
    }

    /**
     * Update the contractor logo.
     */
    public function updateLogo(Request $request)
    {
        $contractor = Auth::guard('contractor')->user();

        $validated = $request->validate([
            'logo' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        // Check if file is valid
        if (!$request->hasFile('logo') || !$request->file('logo')->isValid()) {
            return redirect()->back()->withErrors(['logo' => translate('invalid_file')]);
        }

        $file = $request->file('logo');

        // Delete old logo if exists
        if ($contractor->logo && Storage::disk('public')->exists($contractor->logo)) {
            Storage::disk('public')->delete($contractor->logo);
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

        $filename = 'contractor_' . $contractor->id . '_' . time() . '_' . uniqid() . '.' . $extension;

        $directory = 'logos/contractors';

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
                // Update contractor logo
                $contractor->update([
                    'logo' => $fullPath,
                ]);

                // Refresh the user model in the session
                $contractor->refresh();

                return redirect()->back()->with('success', translate('logo_updated_successfully'));
            } else {
                return redirect()->back()->withErrors(['logo' => translate('file_upload_failed')]);
            }
        } catch (\Exception $e) {
            \Log::error('Logo upload error: ' . $e->getMessage() . ' | Trace: ' . $e->getTraceAsString());
            return redirect()->back()->withErrors(['logo' => translate('file_upload_failed') . ': ' . $e->getMessage()]);
        }
    }
}

