<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class NotificationController extends Controller
{
    /**
     * Open one item from the bell: mark the reminder as read, then go to the idea.
     * It is a POST, so a link preview or a prefetch can never mark reminders as read.
     */
    public function open(Request $request, string $notification)
    {
        // Only the signed-in user's own notifications can be found (404 otherwise).
        $reminder = $request->user()->notifications()->findOrFail($notification);

        $reminder->markAsRead();

        // Keep only the path part ("/ideas/45") and drop the host. So a link made
        // as http://localhost:8000/ideas/45 also works on http://127.0.0.1:8000,
        // and a link to another website can never be followed.
        $path = parse_url((string) $request->query('to', ''), PHP_URL_PATH);

        if (is_string($path) && str_starts_with($path, '/ideas/')) {
            return redirect($path);
        }

        return redirect()->route('idea.index');
    }

    /**
     * "Mark all as read" in the bell.
     */
    public function readAll(Request $request)
    {
        $request->user()->unreadNotifications->markAsRead();

        return back();
    }
}
