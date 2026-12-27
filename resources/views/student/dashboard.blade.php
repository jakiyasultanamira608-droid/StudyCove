<x-layouts.panel title="Student dashboard" :heading="'Hello, '.Str::before(auth()->user()->full_name, ' ')">
    <x-stat-cards :stats="$stats" />

    @if ($activeEnrollments->isEmpty() && $pendingPayments->isEmpty())
        <div class="card border-0 surface-sand mt-4">
            <div class="card-body p-4 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                <div>
                    <h2 class="h5 fw-semibold mb-1">Start learning</h2>
                    <p class="text-body-secondary mb-0">Find your first course. Free courses open straight away.</p>
                </div>
                <a href="{{ route('courses.index') }}" class="btn btn-primary">Browse courses</a>
            </div>
        </div>
    @endif

    @if ($pendingPayments->isNotEmpty())
        <h2 class="h5 fw-semibold mt-5 mb-3">Waiting for payment</h2>
        <div class="card border-0 surface-sand">
            <div class="card-body p-0">
                @foreach ($pendingPayments as $enrollment)
                    <div class="lesson-row">
                        <div style="width: 5rem;" class="flex-shrink-0"><x-course-thumbnail :course="$enrollment->course" /></div>
                        <div class="flex-grow-1 min-w-0">
                            <div class="fw-semibold text-truncate">{{ $enrollment->course->title }}</div>
                            <div class="small text-body-secondary">{{ $enrollment->course->formattedPrice() }} · the first {{ \App\Models\Enrollment::PREVIEW_LESSONS }} lessons are open as a free preview</div>
                        </div>
                        <a href="{{ route('checkout.show', $enrollment->course) }}" class="btn btn-dark btn-sm flex-shrink-0">Pay now</a>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    @if ($activeEnrollments->isNotEmpty())
        <div class="d-flex align-items-center justify-content-between mt-5 mb-3">
            <h2 class="h5 fw-semibold mb-0">Continue learning</h2>
            <a href="{{ route('student.courses.index') }}" class="small text-link-arrow">All my courses</a>
        </div>
        <div class="card border-0">
            <div class="card-body p-0">
                @foreach ($activeEnrollments as $enrollment)
                    <div class="lesson-row">
                        <div style="width: 5rem;" class="flex-shrink-0"><x-course-thumbnail :course="$enrollment->course" /></div>
                        <div class="flex-grow-1 min-w-0">
                            <div class="fw-semibold text-truncate">{{ $enrollment->course->title }}</div>
                            <x-progress-bar :percent="$progressByCourse[$enrollment->course_id] ?? 0" class="mt-1" style="max-width: 18rem;" />
                        </div>
                        <a href="{{ route('courses.learn', $enrollment->course) }}" class="btn btn-primary btn-sm flex-shrink-0">Continue</a>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <div class="row g-4 mt-1">
        <div class="col-lg-6">
            <div class="d-flex align-items-center justify-content-between mt-4 mb-3">
                <h2 class="h5 fw-semibold mb-0">Upcoming deadlines</h2>
                <a href="{{ route('student.assignments.index') }}" class="small text-link-arrow">All assignments</a>
            </div>
            <div class="card border-0">
                <div class="card-body p-0">
                    @forelse ($upcomingAssignments as $assignment)
                        @php($dueWithinADay = $assignment->due_date->lt(now()->addDay()))
                        <a href="{{ route('courses.lessons.show', [$assignment->lesson->course, $assignment->lesson]) }}#assignment-{{ $assignment->id }}"
                           class="lesson-row text-decoration-none text-body">
                            <span class="lesson-number"><i class="bi bi-calendar-event"></i></span>
                            <div class="flex-grow-1 min-w-0">
                                <div class="fw-semibold small text-truncate">{{ $assignment->title }}</div>
                                <div class="small text-body-secondary text-truncate">{{ $assignment->lesson->course->title }}</div>
                            </div>
                            <span @class(['small text-nowrap', 'text-danger fw-semibold' => $dueWithinADay, 'text-body-secondary' => ! $dueWithinADay])
                                  title="{{ $assignment->formattedDueDate() }}">
                                due {{ $assignment->due_date->diffForHumans() }}
                            </span>
                        </a>
                    @empty
                        <div class="text-body-secondary p-4">Nothing due. You are all caught up.</div>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <h2 class="h5 fw-semibold mt-4 mb-3">Recent grades</h2>
            <div class="card border-0">
                <div class="card-body p-0">
                    @forelse ($recentGrades as $submission)
                        @php($lesson = $submission->assignment->lesson)
                        <a href="{{ route('courses.lessons.show', [$lesson->course, $lesson]) }}#assignment-{{ $submission->assignment_id }}"
                           class="lesson-row text-decoration-none text-body">
                            <span class="grade-badge grade-badge-sm">{{ $submission->formattedGrade() }}</span>
                            <div class="flex-grow-1 min-w-0">
                                <div class="fw-semibold small text-truncate">{{ $submission->assignment->title }}</div>
                                <div class="small text-body-secondary text-truncate">{{ $lesson->course->title }} · graded {{ $submission->graded_at->format('j M') }}</div>
                            </div>
                        </a>
                    @empty
                        <div class="text-body-secondary p-4">No grades yet.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</x-layouts.panel>
