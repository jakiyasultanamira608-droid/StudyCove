<?php

namespace App\Http\Controllers;

use App\Models\UserNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * In-app notifications (FR-18). Every user sees only their own.
 */
class NotificationController extends Controller
{
    /**
     * Opening the list clears the bell count, but each message stays highlighted until it is clicked.
     */
    public function index(Request $request): View
    {
        $request->user()->userNotifications()->unseen()->update(['is_seen' => true]);

        return view('notifications.index', [
            'notifications' => $request->user()->userNotifications()->latest('id')->paginate(15),
        ]);
    }

    /**
     * Mark the notification as read and go to the page it is about.
     */
    public function open(Request $request, UserNotification $notification): RedirectResponse
    {
        $this->ensureOwner($request, $notification);

        $notification->update(['is_read' => true, 'is_seen' => true]);

        return redirect($notification->safeLink() ?? route('notifications.index'));
    }

    public function markRead(Request $request, UserNotification $notification): RedirectResponse
    {
        $this->ensureOwner($request, $notification);

        $notification->update(['is_read' => true, 'is_seen' => true]);

        return redirect()->route('notifications.index', $this->currentPage($request));
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $request->user()->userNotifications()->unread()->update(['is_read' => true, 'is_seen' => true]);

        return redirect()->route('notifications.index')
            ->with('success', 'All notifications are marked as read.');
    }

    /**
     * Stay on the same page of the list after marking one notification as read.
     *
     * @return array<string, int>
     */
    private function currentPage(Request $request): array
    {
        $page = $request->integer('page');

        return $page > 1 ? ['page' => $page] : [];
    }

    /**
     * Another user's notification is "not found" rather than forbidden, so ids reveal nothing.
     */
    private function ensureOwner(Request $request, UserNotification $notification): void
    {
        abort_unless($notification->user_id === $request->user()->id, 404);
    }
}
