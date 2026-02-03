<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NotificationRedirectController extends Controller{

    public function go(Request $request, Notification $notification){

        $this->authorizeNotification($notification);

        if ((int) $notification->status !== 1) {
            $notification->update(['status' => 1]);
        }

        $redirect = (string) $request->query('redirect', '');

        return $this->safeRedirect($redirect);
    }

    private function authorizeNotification(Notification $notification): void{

        if (Auth::guard('admin')->check()) {
            abort_unless((bool) $notification->for_admin === true, 403);
            return;
        }

        if (Auth::guard('client')->check()) {
            abort_unless((bool) $notification->for_admin === false, 403);
            abort_unless((int) $notification->client_id === (int) Auth::guard('client')->id(), 403);
            return;
        }

        if (Auth::guard('contractor')->check()) {
            abort_unless((bool) $notification->for_admin === false, 403);
            abort_unless((int) $notification->contractor_id === (int) Auth::guard('contractor')->id(), 403);
            return;
        }

        abort(403);
    }

    private function safeRedirect(string $redirect){

        $redirect = trim($redirect);
        if ($redirect === '' || $redirect === '#') {
            return redirect()->back();
        }

        if (str_starts_with($redirect, '/')) {
            return redirect()->to($redirect);
        }

        // Allow absolute URLs only for the same host
        $parts = @parse_url($redirect);
        $host = $parts['host'] ?? null;
        if ($host && $host !== request()->getHost()) {
            return redirect()->back();
        }

        return redirect()->to($redirect);
    }
}


