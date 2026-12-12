<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        return view('notifications.index', [
            'notifications' => $request->user()->notifications()->latest()->paginate(20),
        ]);
    }

    public function markRead(Request $request, string $notification): RedirectResponse
    {
        $item = $request->user()->notifications()->findOrFail($notification);
        $item->markAsRead();

        $url = $item->data['url'] ?? null;
        $parts = is_string($url) ? parse_url($url) : false;
        if (is_array($parts)
            && ! isset($parts['scheme'])
            && ! isset($parts['host'])
            && isset($parts['path'])
            && str_starts_with($parts['path'], '/')
            && ! str_starts_with($parts['path'], '//')
            && ! str_contains($parts['path'], '\\')) {
            return redirect($url);
        }

        if (filled($item->data['announcement_id'] ?? null)) {
            return redirect()->route('announcements.show', $item->data['announcement_id']);
        }

        return redirect()->route('notifications.index');
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back()->with('status', 'All notifications were marked as read.');
    }
}
