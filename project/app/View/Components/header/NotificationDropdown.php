<?php

namespace App\View\Components\header;

use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use App\Models\Notification;
use Illuminate\Support\Facades\Auth;

class NotificationDropdown extends Component
{
    public $notifications;
    public $alertsRoute;

    /**
     * Create a new component instance.
     */
    public function __construct()
    {
        $this->notifications = collect();
        $this->alertsRoute = '#';

        // Get notifications based on user type
        if (Auth::guard('admin')->check()) {
            // Admin notifications: for_admin = 1
            $this->notifications = Notification::where('for_admin', true)
                ->orderBy('created_at', 'desc')
                ->limit(10)
                ->get();
            $this->alertsRoute = route('admin.alerts');
        } elseif (Auth::guard('client')->check()) {
            // Client notifications: for_admin = 0 and client_id = logged in client id
            $this->notifications = Notification::where('for_admin', false)
                ->where('client_id', Auth::guard('client')->id())
                ->orderBy('created_at', 'desc')
                ->limit(10)
                ->get();
            $this->alertsRoute = route('client.alerts');
        } elseif (Auth::guard('contractor')->check()) {
            // Contractor notifications: for_admin = 0 and contractor_id = logged in contractor id
            $this->notifications = Notification::where('for_admin', false)
                ->where('contractor_id', Auth::guard('contractor')->id())
                ->orderBy('created_at', 'desc')
                ->limit(10)
                ->get();
            $this->alertsRoute = route('contractor.alerts');
        }
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View|Closure|string
    {
        return view('components.header.notification-dropdown');
    }
}
