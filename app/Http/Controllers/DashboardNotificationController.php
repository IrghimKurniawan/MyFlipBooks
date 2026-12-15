<?php

namespace App\Http\Controllers;

use App\Services\DashboardNotificationService;
use Illuminate\Http\Request;

class DashboardNotificationController extends Controller
{
    public function __construct(private DashboardNotificationService $notifications)
    {
    }

    public function read(Request $request, int $notificationId)
    {
        $user = $request->user();
        abort_unless($user, 403);

        $this->notifications->markAsRead($user, $notificationId);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['ok' => true]);
        }

        return back();
    }

    public function readAll(Request $request)
    {
        $user = $request->user();
        abort_unless($user, 403);

        $this->notifications->markAllAsRead($user);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['ok' => true]);
        }

        return back();
    }
}
