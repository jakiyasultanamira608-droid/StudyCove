<x-layouts.panel title="Users">
    <div class="row g-3 mb-4">
        @foreach ([['student', 'Students', 'bi-mortarboard'], ['instructor', 'Instructors', 'bi-person-workspace'], ['admin', 'Administrators', 'bi-shield-lock']] as [$role, $label, $icon])
            <div class="col-sm-4">
                <a href="{{ route('admin.users.index', ['role' => $role]) }}" class="card border-0 stat-card h-100 text-decoration-none text-body">
                    <div class="card-body p-4 d-flex align-items-center gap-3">
                        <span class="stat-icon"><i class="bi {{ $icon }}"></i></span>
                        <div>
                            <div class="stat-value">{{ $roleCounts[$role] ?? 0 }}</div>
                            <div class="small text-body-secondary">{{ $label }}</div>
                        </div>
                    </div>
                </a>
            </div>
        @endforeach
    </div>

    <form method="GET" action="{{ route('admin.users.index') }}" class="card border-0 mb-4" role="search">
        <div class="card-body p-3">
            <div class="row g-2 align-items-end">
                <div class="col-lg-5">
                    <label for="q" class="form-label small mb-1">Search</label>
                    <input type="search" id="q" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="Name, email or phone">
                </div>
                <div class="col-sm-6 col-lg-2">
                    <label for="role" class="form-label small mb-1">Role</label>
                    <select id="role" name="role" class="form-select">
                        <option value="">All</option>
                        @foreach (\App\UserRole::cases() as $role)
                            <option value="{{ $role->value }}" @selected($filters['role'] === $role->value)>{{ $role->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-6 col-lg-3">
                    <label for="status" class="form-label small mb-1">Status</label>
                    <select id="status" name="status" class="form-select">
                        <option value="">All</option>
                        <option value="active" @selected($filters['status'] === 'active')>Active</option>
                        <option value="inactive" @selected($filters['status'] === 'inactive')>Deactivated</option>
                    </select>
                </div>
                <div class="col-lg-2 d-flex gap-2">
                    <button type="submit" class="btn btn-dark flex-grow-1">Filter</button>
                    <a href="{{ route('admin.users.index') }}" class="btn btn-light" title="Clear filters"><i class="bi bi-x-lg"></i></a>
                </div>
            </div>
        </div>
    </form>

    <div class="card border-0">
        <div class="card-body p-0">
            @if ($users->isEmpty())
                <div class="text-center text-body-secondary p-5">
                    <i class="bi bi-people fs-1 d-block mb-2"></i>
                    No users found.
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-soft">
                        <thead>
                            <tr>
                                <th class="ps-4">User</th>
                                <th>Phone</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Joined</th>
                                <th class="pe-4"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($users as $user)
                                <tr>
                                    <td class="ps-4">
                                        <div class="d-flex align-items-center gap-2">
                                            <x-avatar :user="$user" />
                                            <div>
                                                <div class="fw-semibold small">{{ $user->full_name }}</div>
                                                <div class="small text-body-secondary">{{ $user->email }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="small">{{ $user->phone ?? '—' }}</td>
                                    <td class="small">
                                        {{ $user->role->label() }}
                                        @if ($user->isInstructor() && ! $user->instructorProfile?->isApproved())
                                            <div class="text-warning-emphasis">Application pending</div>
                                        @endif
                                    </td>
                                    <td><x-account-status :user="$user" /></td>
                                    <td class="small text-body-secondary text-nowrap">{{ $user->created_at->format('j M Y') }}</td>
                                    <td class="text-end pe-4">
                                        <a href="{{ route('admin.users.show', $user) }}" class="btn btn-light btn-sm">View</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <div class="mt-4">{{ $users->links() }}</div>
</x-layouts.panel>
