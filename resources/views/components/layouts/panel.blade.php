@props(['title' => null, 'heading' => null])

@php
    $user = auth()->user();

    /*
     * Sidebar links per role. A link only shows once its route exists,
     * so later phases add pages here without touching this layout.
     */
    $links = match (true) {
        $user->isAdmin() => [
            ['admin.dashboard', 'Overview', 'bi-grid'],
            ['admin.access-requests.index', 'Requests to teach', 'bi-envelope-paper'],
            ['admin.applications.index', 'Applications', 'bi-person-workspace'],
            ['admin.courses.index', 'Courses', 'bi-journal-check'],
            ['admin.categories.index', 'Categories', 'bi-tags'],
            ['admin.payments.index', 'Payments', 'bi-cash-stack'],
            ['admin.users.index', 'Users', 'bi-people'],
        ],
        $user->isInstructor() => [
            ['instructor.dashboard', 'Overview', 'bi-grid'],
            ['instructor.courses.index', 'My courses', 'bi-journal-richtext'],
            ['instructor.submissions.index', 'Submissions', 'bi-clipboard-check'],
            ['instructor.reviews.index', 'Reviews', 'bi-star'],
        ],
        default => [
            ['student.dashboard', 'Overview', 'bi-grid'],
            ['student.courses.index', 'My courses', 'bi-journal-bookmark'],
            ['student.assignments.index', 'Assignments', 'bi-clipboard'],
            ['student.payments.index', 'Payments', 'bi-receipt'],
        ],
    };

    $links[] = ['notifications.index', 'Notifications', 'bi-bell'];

    $isOnProfile = request()->routeIs('profile.*');
@endphp

<x-layouts.app :title="$title">
    <div class="container py-4">
        <div class="row g-4">
            <aside class="col-lg-3">
                <div class="card border-0 sticky-lg-top" style="top: 6rem; z-index: 1;">
                    <div class="card-body p-3">
                        {{-- The name and picture are the link to the profile. --}}
                        <a href="{{ route('profile.edit') }}" @class(['panel-profile d-flex align-items-center gap-2 p-2 mb-2', 'active' => $isOnProfile])
                           title="Open your profile" @if ($isOnProfile) aria-current="page" @endif>
                            <x-avatar :user="$user" />
                            <div class="min-w-0 flex-grow-1">
                                <div class="fw-semibold text-truncate">{{ $user->full_name }}</div>
                                <div class="small panel-profile-role">{{ $user->role->label() }}</div>
                            </div>
                            <i class="bi bi-chevron-right small panel-profile-arrow" aria-hidden="true"></i>
                            <span class="visually-hidden">, open your profile</span>
                        </a>
                        <nav class="nav flex-column panel-nav gap-1" aria-label="Dashboard">
                            @foreach ($links as [$routeName, $label, $icon])
                                @if (Route::has($routeName))
                                    @php
                                        // "admin.courses.index" is also active on "admin.courses.edit" and similar pages.
                                        $isActive = str_ends_with($routeName, '.dashboard')
                                            ? request()->routeIs($routeName)
                                            : request()->routeIs(Str::beforeLast($routeName, '.').'.*');
                                    @endphp
                                    <a href="{{ route($routeName) }}" @class(['nav-link', 'active' => $isActive])
                                       @if ($isActive) aria-current="page" @endif>
                                        <i class="bi {{ $icon }}"></i> {{ $label }}
                                        @if ($routeName === 'notifications.index' && $user->unseenNotificationsCount() > 0)
                                            <span class="badge rounded-pill text-bg-primary notification-count ms-auto">{{ $user->unseenNotificationsCount() }}<span class="visually-hidden"> new</span></span>
                                        @endif
                                    </a>
                                @endif
                            @endforeach
                        </nav>
                    </div>
                </div>
            </aside>

            <div class="col-lg-9">
                @if ($heading ?? $title)
                    <h1 class="section-title mb-4">{{ $heading ?? $title }}</h1>
                @endif

                {{ $slot }}
            </div>
        </div>
    </div>
</x-layouts.app>
