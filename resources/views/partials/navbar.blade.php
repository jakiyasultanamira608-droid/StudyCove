<header class="site-header">
    <div class="container">
        <nav class="navbar navbar-expand-lg navbar-pill">
            <a class="navbar-brand d-flex align-items-center gap-1" href="{{ route('home') }}">
                <i class="bi bi-mortarboard-fill"></i> {{ config('app.name') }}
            </a>

            <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar"
                    aria-controls="mainNavbar" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="mainNavbar">
                <ul class="navbar-nav ms-lg-4 me-auto gap-lg-2">
                    @if (Route::has('courses.index'))
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('courses.*') ? 'active' : '' }}" href="{{ route('courses.index') }}">Courses</a>
                        </li>
                    @endif
                    @guest
                        @if (Route::has('instructor.apply'))
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('instructor.apply*') ? 'active' : '' }}" href="{{ route('instructor.apply') }}">Teach on {{ config('app.name') }}</a>
                            </li>
                        @endif
                    @endguest
                    @auth
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('*.dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">Dashboard</a>
                        </li>
                    @endauth
                </ul>

                <div class="d-flex flex-column flex-lg-row align-items-lg-center gap-2">
                    @guest
                        <a class="btn btn-outline-secondary" href="{{ route('login') }}">Sign in</a>
                        <a class="btn btn-dark" href="{{ route('register') }}">Get started</a>
                    @endguest

                    @auth
                        @php($unreadNotifications = auth()->user()->unreadNotificationsCount())
                        <a href="{{ route('notifications.index') }}" class="btn btn-outline-secondary position-relative align-self-start align-self-lg-center"
                           title="Notifications" aria-label="Notifications{{ $unreadNotifications > 0 ? ', '.$unreadNotifications.' unread' : '' }}">
                            <i class="bi bi-bell"></i>
                            @if ($unreadNotifications > 0)
                                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill text-bg-primary notification-count">
                                    {{ $unreadNotifications > 99 ? '99+' : $unreadNotifications }}
                                </span>
                            @endif
                        </a>
                        <div class="dropdown">
                            <button class="btn btn-outline-secondary d-flex align-items-center gap-2 ps-2" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <x-avatar :user="auth()->user()" />
                                <span class="text-truncate" style="max-width: 10rem;">{{ auth()->user()->full_name }}</span>
                                <i class="bi bi-chevron-down small"></i>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end shadow border-0 rounded-4 p-2">
                                <li class="px-3 py-2 small text-body-secondary">
                                    Signed in as {{ auth()->user()->role->label() }}
                                </li>
                                <li><a class="dropdown-item rounded-3" href="{{ route('dashboard') }}"><i class="bi bi-grid me-2"></i>Dashboard</a></li>
                                <li><a class="dropdown-item rounded-3" href="{{ route('profile.edit') }}"><i class="bi bi-person me-2"></i>Profile</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf
                                        <button type="submit" class="dropdown-item rounded-3"><i class="bi bi-box-arrow-right me-2"></i>Log out</button>
                                    </form>
                                </li>
                            </ul>
                        </div>
                    @endauth
                </div>
            </div>
        </nav>
    </div>
</header>
