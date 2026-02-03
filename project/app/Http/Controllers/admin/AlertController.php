<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Http\Request;

class AlertController extends Controller
{
    public function index()
    {
        $notifications = Notification::where('for_admin', true)
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return view('admin-views.alerts.index', [
            'title' => translate('alerts'),
            'notifications' => $notifications,
        ]);
    }
}

