<x-layouts.panel :title="$course->title" heading="">
    <a href="{{ route('instructor.courses.index') }}" class="text-link-arrow small d-inline-block mb-3">
        <i class="bi bi-arrow-left"></i> My courses
    </a>

    @error('course')
        <div class="alert alert-danger">{{ $message }}</div>
    @enderror

    @if ($course->isRejected())
        <div class="alert alert-danger">
            <div class="fw-semibold mb-1"><i class="bi bi-x-circle me-1"></i> This course was not approved</div>
            <div class="mb-2" style="white-space: pre-line;">{{ $course->rejection_reason }}</div>
            <a href="{{ route('instructor.courses.edit', $course) }}" class="btn btn-sm btn-dark">Make changes and resubmit</a>
        </div>
    @elseif ($course->isPending())
        <div class="alert alert-warning">
            <i class="bi bi-hourglass-split me-1"></i>
            Waiting for an administrator to review this course. Students cannot see it yet. You can keep adding lessons.
        </div>
    @endif

    <div class="card border-0 mb-4">
        <div class="card-body p-4">
            <div class="row g-4 align-items-center">
                <div class="col-md-4">
                    <x-course-thumbnail :course="$course" />
                </div>
                <div class="col-md-8">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                        <x-course-status :course="$course" />
                        <span class="small text-body-secondary">{{ $course->course_code }} · {{ $course->category->name }}</span>
                    </div>
                    <h1 class="section-title h2 mb-2">{{ $course->title }}</h1>
                    <div class="d-flex flex-wrap gap-4 small text-body-secondary mb-3">
                        <span class="fw-semibold text-body fs-6">{{ $course->formattedPrice() }}</span>
                        <span><i class="bi bi-collection-play me-1"></i>{{ $course->lessons->count() }} {{ Str::plural('lesson', $course->lessons->count()) }}</span>
                        <span><i class="bi bi-people me-1"></i>{{ $course->enrollments_count }} enrolled</span>
                    </div>
                    @if ($course->instructors->count() > 1)
                        <p class="small text-body-secondary mb-3">
                            <i class="bi bi-person-workspace me-1"></i>
                            Taught together with {{ $course->instructors->reject(fn ($instructor) => $instructor->is(auth()->user()))->pluck('full_name')->join(', ', ' and ') }}.
                            Everyone on the team has the same access.
                        </p>
                    @endif
                    <div class="d-flex flex-wrap gap-2">
                        <a href="{{ route('instructor.courses.edit', $course) }}" class="btn btn-light btn-sm">
                            <i class="bi bi-pencil me-1"></i> Edit details
                        </a>
                        @if ($course->enrollments_count === 0)
                            <form method="POST" action="{{ route('instructor.courses.destroy', $course) }}"
                                  onsubmit="return confirm({{ Js::from('Delete "'.$course->title.'" with all its lessons and assignments? This cannot be undone.') }});">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-outline-secondary btn-sm">
                                    <i class="bi bi-trash me-1"></i> Delete course
                                </button>
                            </form>
                        @else
                            <span class="small text-body-secondary align-self-center">Courses with enrolled students cannot be deleted.</span>
                        @endif
                    </div>
                </div>
            </div>

            <hr class="my-4">

            <h2 class="h6 fw-semibold">Description</h2>
            <p class="text-body-secondary mb-0 lesson-content">{{ $course->description }}</p>
        </div>
    </div>

    <div class="card border-0" id="lessons">
        <div class="card-body p-0">
            <div class="d-flex align-items-center justify-content-between gap-3 p-4 pb-3">
                <div>
                    <h2 class="h5 fw-semibold mb-0">Lessons</h2>
                    @unless ($course->isFree())
                        <div class="small text-body-secondary">The first two lessons are a free preview for students.</div>
                    @endunless
                </div>
                <a href="{{ route('instructor.courses.lessons.create', $course) }}" class="btn btn-primary btn-sm">
                    <i class="bi bi-plus-lg me-1"></i> Add lesson
                </a>
            </div>

            @forelse ($course->lessons as $lesson)
                <div class="lesson-row">
                    <span class="lesson-number">{{ $loop->iteration }}</span>
                    <div class="flex-grow-1 min-w-0">
                        <div class="fw-semibold text-truncate">{{ $lesson->title }}</div>
                        <div class="small text-body-secondary d-flex flex-wrap gap-3">
                            @if ($lesson->video_url)
                                <span><i class="bi bi-play-circle me-1"></i>Video link</span>
                            @endif
                            @if ($lesson->attachment)
                                <a href="{{ route('lessons.attachment', $lesson) }}" target="_blank" class="text-body-secondary">
                                    <i class="bi {{ $lesson->attachmentIcon() }} me-1"></i>{{ $lesson->attachmentName() }}
                                </a>
                            @endif
                            @if ($lesson->assignments_count > 0)
                                <span><i class="bi bi-clipboard me-1"></i>{{ $lesson->assignments_count }} {{ Str::plural('assignment', $lesson->assignments_count) }}</span>
                            @endif
                            @if (! $course->isFree() && $loop->iteration <= 2)
                                <span class="text-success"><i class="bi bi-unlock me-1"></i>Free preview</span>
                            @endif
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-1 flex-shrink-0">
                        <form method="POST" action="{{ route('instructor.courses.lessons.move', [$course, $lesson]) }}">
                            @csrf
                            <input type="hidden" name="direction" value="up">
                            <button type="submit" class="icon-button" title="Move up" aria-label="Move {{ $lesson->title }} up" @disabled($loop->first)>
                                <i class="bi bi-arrow-up"></i>
                            </button>
                        </form>
                        <form method="POST" action="{{ route('instructor.courses.lessons.move', [$course, $lesson]) }}">
                            @csrf
                            <input type="hidden" name="direction" value="down">
                            <button type="submit" class="icon-button" title="Move down" aria-label="Move {{ $lesson->title }} down" @disabled($loop->last)>
                                <i class="bi bi-arrow-down"></i>
                            </button>
                        </form>
                        <a href="{{ route('instructor.courses.lessons.edit', [$course, $lesson]) }}" class="icon-button" title="Edit" aria-label="Edit {{ $lesson->title }}">
                            <i class="bi bi-pencil"></i>
                        </a>
                        <form method="POST" action="{{ route('instructor.courses.lessons.destroy', [$course, $lesson]) }}"
                              onsubmit="return confirm({{ Js::from('Delete the lesson "'.$lesson->title.'"? Its assignments will be deleted too.') }});">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="icon-button" title="Delete" aria-label="Delete {{ $lesson->title }}">
                                <i class="bi bi-trash"></i>
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="text-center text-body-secondary px-4 pb-5 pt-3">
                    <i class="bi bi-collection-play fs-1 d-block mb-2"></i>
                    No lessons yet. Add the first one so the administrator can review your course.
                </div>
            @endforelse
        </div>
    </div>

    <div class="card border-0 mt-4" id="assignments">
        <div class="card-body p-0">
            <div class="d-flex align-items-center justify-content-between gap-3 p-4 pb-3">
                <div>
                    <h2 class="h5 fw-semibold mb-0">Assignments</h2>
                    <div class="small text-body-secondary">Students with full access hand in one file per assignment before the due date.</div>
                </div>
                @if ($course->lessons->isNotEmpty())
                    <a href="{{ route('instructor.courses.assignments.create', $course) }}" class="btn btn-primary btn-sm">
                        <i class="bi bi-plus-lg me-1"></i> Add assignment
                    </a>
                @endif
            </div>

            @forelse ($assignments as $assignment)
                <div class="lesson-row">
                    <span class="lesson-number"><i class="bi bi-clipboard"></i></span>
                    <div class="flex-grow-1 min-w-0">
                        <a href="{{ route('instructor.courses.assignments.show', [$course, $assignment]) }}" class="fw-semibold text-body text-truncate d-block">{{ $assignment->title }}</a>
                        <div class="small text-body-secondary d-flex flex-wrap gap-3">
                            <span><i class="bi bi-collection-play me-1"></i>{{ $assignment->lesson->title }}</span>
                            <span @class(['text-danger' => ! $assignment->isOpen()])><i class="bi bi-calendar-event me-1"></i>{{ $assignment->isOpen() ? 'Due' : 'Closed' }} {{ $assignment->formattedDueDate() }}</span>
                            <span><i class="bi bi-inbox me-1"></i>{{ $assignment->submissions_count }} submitted</span>
                            @if ($assignment->submissions_count > $assignment->graded_count)
                                <span class="text-warning-emphasis"><i class="bi bi-hourglass-split me-1"></i>{{ $assignment->submissions_count - $assignment->graded_count }} to grade</span>
                            @endif
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-1 flex-shrink-0">
                        <a href="{{ route('instructor.courses.assignments.show', [$course, $assignment]) }}" class="icon-button" title="Submissions" aria-label="Submissions for {{ $assignment->title }}">
                            <i class="bi bi-inbox"></i>
                        </a>
                        <a href="{{ route('instructor.courses.assignments.edit', [$course, $assignment]) }}" class="icon-button" title="Edit" aria-label="Edit {{ $assignment->title }}">
                            <i class="bi bi-pencil"></i>
                        </a>
                        <form method="POST" action="{{ route('instructor.courses.assignments.destroy', [$course, $assignment]) }}"
                              onsubmit="return confirm({{ Js::from('Delete the assignment "'.$assignment->title.'"? All submissions and grades for it will be deleted too.') }});">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="icon-button" title="Delete" aria-label="Delete {{ $assignment->title }}">
                                <i class="bi bi-trash"></i>
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="text-center text-body-secondary px-4 pb-5 pt-3">
                    <i class="bi bi-clipboard fs-1 d-block mb-2"></i>
                    {{ $course->lessons->isEmpty() ? 'Add a lesson first, then you can add assignments to it.' : 'No assignments yet.' }}
                </div>
            @endforelse
        </div>
    </div>

    <div class="card border-0 mt-4" id="students">
        <div class="card-body p-0">
            <div class="p-4 pb-3">
                <h2 class="h5 fw-semibold mb-0">Students</h2>
                <div class="small text-body-secondary">{{ $enrollments->count() }} enrolled</div>
            </div>
            @if ($enrollments->isEmpty())
                <div class="text-body-secondary px-4 pb-4">No students yet.</div>
            @else
                <div class="table-responsive">
                    <table class="table table-soft">
                        <thead>
                            <tr>
                                <th class="ps-4">Student</th>
                                <th>Status</th>
                                <th>Enrolled</th>
                                <th style="min-width: 10rem;">Progress</th>
                                <th class="pe-4">Last activity</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($enrollments as $enrollment)
                                <tr>
                                    <td class="ps-4">
                                        <div class="d-flex align-items-center gap-2">
                                            <x-avatar :user="$enrollment->user" />
                                            <div>
                                                <div class="fw-semibold small">{{ $enrollment->user->full_name }}</div>
                                                <div class="small text-body-secondary">{{ $enrollment->user->email }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        @if ($enrollment->isActive())
                                            <span class="badge rounded-pill text-bg-success">Active</span>
                                        @else
                                            <span class="badge rounded-pill text-bg-warning">Payment pending</span>
                                        @endif
                                    </td>
                                    <td class="small text-body-secondary">{{ $enrollment->enrolled_at?->format('j M Y') }}</td>
                                    <td><x-progress-bar :percent="$progressByStudent[$enrollment->user_id] ?? 0" /></td>
                                    @php($lastActivity = $lastActivityByStudent[$enrollment->user_id] ?? $enrollment->enrolled_at)
                                    <td class="small text-body-secondary pe-4 text-nowrap" title="{{ $lastActivity?->format('j M Y, g:i A') }}">
                                        {{ $lastActivity?->diffForHumans() ?? '—' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</x-layouts.panel>
