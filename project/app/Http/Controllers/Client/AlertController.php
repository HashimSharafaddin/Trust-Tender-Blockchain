<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AlertController extends Controller
{
    public function index()
    {
        $notifications = Notification::where('for_admin', false)
            ->where('client_id', Auth::guard('client')->id())
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return view('client-views.pages.alerts.index', [
            'title' => translate('alerts'),
            'notifications' => $notifications,
        ]);
    }
}

