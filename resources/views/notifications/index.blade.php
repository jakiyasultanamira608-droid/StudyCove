<x-layouts.panel title="Notifications" heading="">
    @php($unread = auth()->user()->unreadNotificationsCount())

    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <h1 class="section-title mb-0">Notifications</h1>
            <div class="small text-body-secondary">{{ $unread === 0 ? 'You are all caught up.' : $unread.' unread' }}</div>
        </div>
        @if ($unread > 0)
            <form method="POST" action="{{ route('notifications.read-all') }}">
                @csrf
                <button type="submit" class="btn btn-light"><i class="bi bi-check2-all me-1"></i> Mark all as read</button>
            </form>
        @endif
    </div>

    <div class="card border-0">
        <div class="card-body p-0">
            @forelse ($notifications as $notification)
                <div @class(['notification-row', 'is-unread' => ! $notification->is_read])>
                    <span class="notification-dot" aria-hidden="true"></span>
                    <div class="flex-grow-1 min-w-0">
                        @if ($notification->safeLink())
                            <a href="{{ route('notifications.open', $notification) }}" class="notification-message">{{ $notification->message }}</a>
                        @else
                            <span class="notification-message">{{ $notification->message }}</span>
                        @endif
                        <div class="small text-body-secondary" title="{{ $notification->created_at->format('j M Y, g:i A') }}">
                            {{ $notification->created_at->diffForHumans() }}
                            @unless ($notification->is_read) · <span class="visually-hidden">Unread</span><span aria-hidden="true">New</span> @endunless
                        </div>
                    </div>
                    @unless ($notification->is_read)
                        <form method="POST" action="{{ route('notifications.read', $notification) }}" class="flex-shrink-0">
                            @csrf
                            <input type="hidden" name="page" value="{{ $notifications->currentPage() }}">
                            <button type="submit" class="icon-button" title="Mark as read" aria-label="Mark as read">
                                <i class="bi bi-check2"></i>
                            </button>
                        </form>
                    @endunless
                </div>
            @empty
                <div class="text-center text-body-secondary p-5">
                    <i class="bi bi-bell fs-1 d-block mb-2"></i>
                    No notifications yet.
                </div>
            @endforelse
        </div>
    </div>

    <div class="mt-4">{{ $notifications->links() }}</div>
</x-layouts.panel>
