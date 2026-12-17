<x-layouts.panel title="Student dashboard" :heading="'Hello, '.Str::before(auth()->user()->full_name, ' ')">
    <x-stat-cards :stats="$stats" />

    @if ($recentEnrollments->isEmpty())
        <div class="card border-0 surface-sand mt-4">
            <div class="card-body p-4 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                <div>
                    <h2 class="h5 fw-semibold mb-1">Start learning</h2>
                    <p class="text-body-secondary mb-0">Find your first course. Free courses open straight away.</p>
                </div>
                <a href="{{ route('courses.index') }}" class="btn btn-primary">Browse courses</a>
            </div>
        </div>
    @else
        <div class="d-flex align-items-center justify-content-between mt-5 mb-3">
            <h2 class="h5 fw-semibold mb-0">Continue learning</h2>
            <a href="{{ route('student.courses.index') }}" class="small text-link-arrow">All my courses</a>
        </div>
        <div class="card border-0">
            <div class="card-body p-0">
                @foreach ($recentEnrollments as $enrollment)
                    <div class="lesson-row">
                        <div style="width: 5rem;" class="flex-shrink-0"><x-course-thumbnail :course="$enrollment->course" /></div>
                        <div class="flex-grow-1 min-w-0">
                            <div class="fw-semibold text-truncate">{{ $enrollment->course->title }}</div>
                            <x-progress-bar :percent="$progressByCourse[$enrollment->course_id] ?? 0" class="mt-1" style="max-width: 18rem;" />
                        </div>
                        <a href="{{ route('courses.learn', $enrollment->course) }}" class="btn btn-primary btn-sm flex-shrink-0">
                            {{ $enrollment->isActive() ? 'Continue' : 'Preview' }}
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</x-layouts.panel>
