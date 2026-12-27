<x-layouts.panel title="Instructor dashboard" :heading="'Hello, '.Str::before(auth()->user()->full_name, ' ')">
    <x-stat-cards :stats="$stats" />

    @if ($courses->isEmpty())
        <div class="card border-0 surface-sky mt-4">
            <div class="card-body p-4 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                <div>
                    <h2 class="h5 fw-semibold mb-1">Your teaching space</h2>
                    <p class="text-body-secondary mb-0">Create your first course, add lessons and send it to the admin for approval.</p>
                </div>
                <a href="{{ route('instructor.courses.create') }}" class="btn btn-primary">Create a course</a>
            </div>
        </div>
    @else
        <div class="d-flex align-items-center justify-content-between mt-5 mb-3">
            <h2 class="h5 fw-semibold mb-0">My courses</h2>
            <a href="{{ route('instructor.courses.index') }}" class="small text-link-arrow">Manage courses</a>
        </div>
        <div class="card border-0">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th scope="col">Course</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="text-end">Students</th>
                            <th scope="col">Rating</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($courses as $course)
                            <tr>
                                <td>
                                    <a href="{{ route('instructor.courses.show', $course) }}" class="fw-semibold text-decoration-none">{{ $course->title }}</a>
                                    <div class="small text-body-secondary">{{ $course->course_code }} · {{ $course->formattedPrice() }}</div>
                                </td>
                                <td><x-course-status :course="$course" /></td>
                                <td class="text-end">{{ $course->active_students_count }}</td>
                                <td><x-star-rating :rating="$course->averageRating()" :count="$course->reviews_count ?: null" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <div class="d-flex align-items-center justify-content-between mt-5 mb-3">
        <h2 class="h5 fw-semibold mb-0">Waiting to be graded</h2>
        <a href="{{ route('instructor.submissions.index') }}" class="small text-link-arrow">All submissions</a>
    </div>
    <div class="card border-0">
        <div class="card-body p-0">
            @forelse ($submissionsToGrade as $submission)
                @php($assignment = $submission->assignment)
                <a href="{{ route('instructor.courses.assignments.show', [$assignment->lesson->course, $assignment]) }}#submission-{{ $submission->id }}"
                   class="lesson-row text-decoration-none text-body">
                    <x-avatar :user="$submission->user" />
                    <div class="flex-grow-1 min-w-0">
                        <div class="fw-semibold small text-truncate">{{ $submission->user->full_name }} · {{ $assignment->title }}</div>
                        <div class="small text-body-secondary text-truncate">{{ $assignment->lesson->course->title }}</div>
                    </div>
                    <span class="small text-body-secondary text-nowrap">submitted {{ $submission->submitted_at->diffForHumans() }}</span>
                </a>
            @empty
                <div class="text-body-secondary p-4">Nothing to grade right now.</div>
            @endforelse
        </div>
    </div>
</x-layouts.panel>
