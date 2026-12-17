<?php

namespace App\Http\Controllers;

use App\Notifications\LeaveApprovedNotification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function unread(Request $request)
    {
        $user = $request->user();
        $notifications = $user->unreadNotifications()
            ->where('type', LeaveApprovedNotification::class)
            ->latest()
            ->get();

        if ($notifications->isNotEmpty()) {
            $user->unreadNotifications()
                ->where('type', LeaveApprovedNotification::class)
                ->whereIn('id', $notifications->modelKeys())
                ->update(['read_at' => now()]);
        }

        return response()->json($notifications->map(fn ($notification) => [
            'title' => $notification->data['title'],
            'message' => $notification->data['message'],
            'url' => $notification->data['url'],
        ])->values());
    }
}
