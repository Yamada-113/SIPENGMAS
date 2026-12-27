<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class NotificationController extends Controller
{
    public function markAllRead()
    {
        Auth::user()->unreadNotifications->markAsRead();
        Cache::forget('layout_notifications_'.Auth::id());
        return redirect()->back();
    }

    public function readAndRedirect($id)
    {
        $notification = Auth::user()->notifications()->find($id);
        if ($notification) {
            $notification->markAsRead();
            Cache::forget('layout_notifications_'.Auth::id());
            $targetUrl = $notification->data['url'] ?? null;
            if ($targetUrl && $targetUrl !== '#') {
                return redirect($targetUrl);
            }
            if (isset($notification->data['proposal_id'])) {
                return redirect()->route('dosen.detail_proposal', $notification->data['proposal_id']);
            }
            return redirect()->route('dashboard');
        }
        return back();
    }
}
