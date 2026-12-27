<x-layouts.panel :title="$user->full_name" heading="">
    <a href="{{ route('admin.users.index') }}" class="text-link-arrow small d-inline-block mb-3">
        <i class="bi bi-arrow-left"></i> All users
    </a>

    @error('account')
        <div class="alert alert-danger">{{ $message }}</div>
    @enderror

    <div class="card border-0 mb-4">
        <div class="card-body p-4">
            <div class="d-flex flex-wrap align-items-center gap-3 mb-4">
                <x-avatar :user="$user" size="lg" />
                <div class="flex-grow-1">
                    <h1 class="section-title mb-1">{{ $user->full_name }}</h1>
                    <div class="d-flex flex-wrap align-items-center gap-2 small text-body-secondary">
                        <span>{{ $user->role->label() }}</span>
                        <x-account-status :user="$user" />
                    </div>
                </div>

                <div class="text-end">
                    @if ($user->is(auth()->user()))
                        <div class="small text-body-secondary">This is your own account.</div>
                    @elseif ($user->is_active && $isLastActiveAdmin)
                        <div class="small text-body-secondary">The last active administrator cannot be deactivated.</div>
                    @elseif ($user->is_active)
                        <form method="POST" action="{{ route('admin.users.deactivate', $user) }}"
                              onsubmit="return confirm({{ Js::from('Deactivate '.$user->full_name.'? They will be signed out and will not be able to log in.') }});">
                            @csrf
                            <button type="submit" class="btn btn-outline-danger"><i class="bi bi-person-slash me-1"></i> Deactivate account</button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('admin.users.activate', $user) }}">
                            @csrf
                            <button type="submit" class="btn btn-primary"><i class="bi bi-person-check me-1"></i> Activate account</button>
                        </form>
                    @endif
                </div>
            </div>

            <dl class="detail-list row mb-0">
                <div class="col-sm-6 col-lg-4"><dt>Email</dt><dd>{{ $user->email }}</dd></div>
                <div class="col-sm-6 col-lg-4"><dt>Phone</dt><dd>{{ $user->phone ?? '—' }}</dd></div>
                <div class="col-sm-6 col-lg-4"><dt>Joined</dt><dd>{{ $user->created_at->format('j M Y') }}</dd></div>
                @if ($user->bio)
                    <div class="col-12"><dt>About</dt><dd>{{ $user->bio }}</dd></div>
                @endif
            </dl>
        </div>
    </div>

    @if ($user->isStudent())
        <div class="row g-3 mb-4">
            @foreach ($facts as $label => $value)
                <div class="col-sm-4">
                    <div class="card border-0 h-100">
                        <div class="card-body p-4">
                            <div class="stat-value mb-1">{{ $value }}</div>
                            <div class="small text-body-secondary">{{ $label }}</div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="card border-0">
            <div class="card-body p-0">
                <h2 class="h5 fw-semibold p-4 pb-3 mb-0">Enrolled courses</h2>
                @if ($enrollments->isEmpty())
                    <div class="text-body-secondary px-4 pb-4">Not enrolled in any course yet.</div>
                @else
                    <div class="table-responsive">
                        <table class="table table-soft">
                            <thead>
                                <tr>
                                    <th class="ps-4">Course</th>
                                    <th>Status</th>
                                    <th>Enrolled</th>
                                    <th class="pe-4" style="min-width: 10rem;">Progress</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($enrollments as $enrollment)
                                    <tr>
                                        <td class="ps-4 small fw-semibold">{{ $enrollment->course->title }}</td>
                                        <td>
                                            @if ($enrollment->isActive())
                                                <span class="badge rounded-pill text-bg-success">Active</span>
                                            @else
                                                <span class="badge rounded-pill text-bg-warning">Payment pending</span>
                                            @endif
                                        </td>
                                        <td class="small text-body-secondary">{{ $enrollment->enrolled_at?->format('j M Y') }}</td>
                                        <td class="pe-4"><x-progress-bar :percent="$progressByCourse[$enrollment->course_id] ?? 0" /></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    @elseif ($user->isInstructor())
        @if ($profile = $user->instructorProfile)
            <div class="card border-0 mb-4">
                <div class="card-body p-4">
                    <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
                        <h2 class="h5 fw-semibold mb-0">Instructor profile</h2>
                        @if ($profile->cv_file)
                            <a href="{{ route('admin.applications.cv', $profile) }}" class="btn btn-light btn-sm"><i class="bi bi-file-earmark-person me-1"></i> Download CV</a>
                        @endif
                    </div>
                    <dl class="detail-list row mb-0">
                        <div class="col-sm-6"><dt>Qualification</dt><dd>{{ $profile->qualification }}</dd></div>
                        <div class="col-sm-6"><dt>Institution</dt><dd>{{ $profile->institution }}</dd></div>
                        <div class="col-sm-6"><dt>Experience</dt><dd>{{ $profile->years_experience }} {{ Str::plural('year', $profile->years_experience) }}</dd></div>
                        <div class="col-sm-6"><dt>Application</dt><dd>{{ $profile->isApproved() ? 'Approved '.$profile->approved_at?->format('j M Y') : 'Waiting for review' }}</dd></div>
                        <div class="col-12"><dt>Skills</dt><dd>{{ $profile->skills }}</dd></div>
                    </dl>
                </div>
            </div>
        @endif

        <div class="card border-0">
            <div class="card-body p-0">
                <h2 class="h5 fw-semibold p-4 pb-3 mb-0">Courses</h2>
                @if ($courses->isEmpty())
                    <div class="text-body-secondary px-4 pb-4">No courses yet.</div>
                @else
                    <div class="table-responsive">
                        <table class="table table-soft">
                            <thead>
                                <tr>
                                    <th class="ps-4">Course</th>
                                    <th>Status</th>
                                    <th class="text-center">Lessons</th>
                                    <th class="text-center">Students</th>
                                    <th class="pe-4">Rating</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($courses as $course)
                                    <tr>
                                        <td class="ps-4">
                                            <a href="{{ route('admin.courses.show', $course) }}" class="small fw-semibold">{{ $course->title }}</a>
                                            <div class="small text-body-secondary">{{ $course->course_code }} · {{ $course->formattedPrice() }}</div>
                                        </td>
                                        <td><x-course-status :course="$course" /></td>
                                        <td class="text-center">{{ $course->lessons_count }}</td>
                                        <td class="text-center">{{ $course->enrollments_count }}</td>
                                        <td class="pe-4"><x-star-rating :rating="$course->reviews_avg_rating !== null ? (float) $course->reviews_avg_rating : null" /></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    @endif
</x-layouts.panel>
