<?php

namespace App\View\Components\header;

use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\Component;

class UserDropdown extends Component
{
    public $user;
    public $logoutRoute;
    public $profileRoute;
    public $userName;
    public $userEmail;
    public $userAvatar;

    /**
     * Create a new component instance.
     */
    public function __construct()
    {
        // Check which guard is authenticated
        if (Auth::guard('admin')->check()) {
            $this->user = Auth::guard('admin')->user();
            $this->logoutRoute = route('admin.logout');
            $this->profileRoute = route('admin.profile');
            $this->userName = $this->user->name ?? 'Admin';
            $this->userEmail = $this->user->email ?? '';
            // Admin always uses static user icon
            $this->userAvatar = null; // Will use SVG icon
        } elseif (Auth::guard('client')->check()) {
            $this->user = Auth::guard('client')->user();
            $this->logoutRoute = route('client.logout');
            $this->profileRoute = route('client.profile');
            $this->userName = $this->user->person_name ?? $this->user->company_name ?? 'Client';
            $this->userEmail = $this->user->email ?? '';
            // Client: use logo if available, else use SVG icon (same as admin)
            if (!empty($this->user->logo)) {
                $this->userAvatar = Storage::disk('public')->url($this->user->logo);
            } else {
                $this->userAvatar = null; // Will use SVG icon (same as admin)
            }
        } elseif (Auth::guard('contractor')->check()) {
            $this->user = Auth::guard('contractor')->user();
            $this->logoutRoute = route('contractor.logout');
            $this->profileRoute = route('contractor.profile');
            $this->userName = $this->user->person_name ?? 'Contractor';
            $this->userEmail = $this->user->email ?? '';
            // Contractor: use logo if available, else use SVG icon (same as admin)
            if (!empty($this->user->logo)) {
                $this->userAvatar = Storage::disk('public')->url($this->user->logo);
            } else {
                $this->userAvatar = null; // Will use SVG icon (same as admin)
            }
        } else {
            $this->user = null;
            $this->logoutRoute = '#';
            $this->profileRoute = '#';
            $this->userName = 'Guest';
            $this->userEmail = '';
            $this->userAvatar = null; // Will use SVG icon
        }
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View|Closure|string
    {
        return view('components.header.user-dropdown');
    }
}
