<x-layouts.panel :title="'Review: '.$course->title" heading="">
    <a href="{{ route('admin.courses.index', ['status' => $course->status]) }}" class="text-link-arrow small d-inline-block mb-3">
        <i class="bi bi-arrow-left"></i> Courses
    </a>

    @error('course')
        <div class="alert alert-danger">{{ $message }}</div>
    @enderror

    <div class="row g-4">
        <div class="col-xl-8">
            <div class="card border-0 mb-4">
                <div class="card-body p-4">
                    <x-course-thumbnail :course="$course" class="mb-4" />
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                        <x-course-status :course="$course" />
                        <span class="small text-body-secondary">{{ $course->course_code }} · {{ $course->category->name }}</span>
                    </div>
                    <h1 class="section-title h2 mb-2">{{ $course->title }}</h1>
                    <div class="d-flex flex-wrap gap-4 small text-body-secondary mb-3">
                        <span class="fw-semibold text-body fs-6">{{ $course->formattedPrice() }}</span>
                        <span><i class="bi bi-people me-1"></i>{{ $course->instructorNames() }}</span>
                        <span><i class="bi bi-collection-play me-1"></i>{{ $course->lessons->count() }} {{ Str::plural('lesson', $course->lessons->count()) }}</span>
                    </div>
                    <p class="lesson-content mb-0">{{ $course->description }}</p>
                </div>
            </div>

            <h2 class="h5 fw-semibold mb-3">Lessons</h2>
            @if ($course->lessons->isEmpty())
                <div class="card border-0">
                    <div class="card-body p-4 text-body-secondary">This course has no lessons yet.</div>
                </div>
            @else
                <div class="accordion" id="lesson-preview">
                    @foreach ($course->lessons as $lesson)
                        <div class="card border-0 mb-2">
                            <button class="btn text-start p-4 d-flex align-items-center gap-3 collapsed" type="button"
                                    data-bs-toggle="collapse" data-bs-target="#lesson-{{ $lesson->id }}" aria-expanded="false" aria-controls="lesson-{{ $lesson->id }}">
                                <span class="lesson-number">{{ $loop->iteration }}</span>
                                <span class="fw-semibold flex-grow-1">{{ $lesson->title }}</span>
                                <i class="bi bi-chevron-down text-body-secondary"></i>
                            </button>
                            <div id="lesson-{{ $lesson->id }}" class="collapse" data-bs-parent="#lesson-preview">
                                <div class="px-4 pb-4">
                                    <p class="lesson-content">{{ $lesson->content }}</p>

                                    @if ($lesson->video_url || $lesson->attachment)
                                        <div class="d-flex flex-wrap gap-2 mb-3">
                                            @if ($lesson->video_url)
                                                <a href="{{ $lesson->video_url }}" target="_blank" rel="noopener noreferrer" class="btn btn-light btn-sm">
                                                    <i class="bi bi-play-circle me-1"></i> Open video link
                                                </a>
                                            @endif
                                            @if ($lesson->attachment)
                                                <a href="{{ route('lessons.attachment', $lesson) }}" target="_blank" class="btn btn-light btn-sm">
                                                    <i class="bi {{ $lesson->attachmentIcon() }} me-1"></i> {{ $lesson->attachmentName() }}
                                                </a>
                                            @endif
                                        </div>
                                    @endif

                                    @foreach ($lesson->assignments as $assignment)
                                        <div class="surface-sky rounded-4 p-3 mb-2">
                                            <div class="small fw-semibold"><i class="bi bi-clipboard me-1"></i> Assignment: {{ $assignment->title }}</div>
                                            <div class="small">{{ $assignment->description }}</div>
                                            <div class="small text-body-secondary">Due {{ $assignment->due_date->format('j M Y, g:i A') }}</div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="col-xl-4">
            <div class="sticky-xl-top" style="top: 6rem;">
            <div class="card border-0 mb-4" id="teaching-team">
                <div class="card-body p-4">
                    <h2 class="h6 fw-semibold mb-1">Teaching team</h2>
                    <p class="small text-body-secondary mb-3">Every instructor here can edit the course, manage lessons and assignments, grade work and reply to reviews.</p>

                    @error('team', 'team')
                        <div class="alert alert-danger small py-2">{{ $message }}</div>
                    @enderror
                    @error('instructor_id', 'team')
                        <div class="alert alert-danger small py-2">{{ $message }}</div>
                    @enderror

                    <ul class="list-unstyled mb-3">
                        @foreach ($course->instructors as $instructor)
                            <li class="d-flex align-items-center gap-2 py-2 @unless ($loop->last) border-bottom @endunless">
                                <x-avatar :user="$instructor" />
                                <div class="flex-grow-1 min-w-0">
                                    <a href="{{ route('admin.users.show', $instructor) }}" class="small fw-semibold text-decoration-none text-truncate d-block">{{ $instructor->full_name }}</a>
                                    @if ($instructor->id === $course->instructor_id)
                                        <span class="small text-body-secondary">Created the course</span>
                                    @endif
                                </div>
                                @if ($course->instructors->count() > 1)
                                    <form method="POST" action="{{ route('admin.courses.instructors.destroy', [$course, $instructor]) }}"
                                          onsubmit="return confirm({{ Js::from('Remove '.$instructor->full_name.' from this course?') }});">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-light" aria-label="Remove {{ $instructor->full_name }}">
                                            <i class="bi bi-x-lg"></i>
                                        </button>
                                    </form>
                                @endif
                            </li>
                        @endforeach
                    </ul>

                    @if ($availableInstructors->isEmpty())
                        <p class="small text-body-secondary mb-0">There are no other approved instructors to add.</p>
                    @else
                        <form method="POST" action="{{ route('admin.courses.instructors.store', $course) }}" novalidate>
                            @csrf
                            <label for="instructor_id" class="form-label small fw-semibold">Add an instructor</label>
                            <div class="d-flex gap-2">
                                <select id="instructor_id" name="instructor_id" class="form-select form-select-sm" required>
                                    <option value="">Choose…</option>
                                    @foreach ($availableInstructors as $available)
                                        <option value="{{ $available->id }}" @selected((int) old('instructor_id') === $available->id)>{{ $available->full_name }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="btn btn-sm btn-dark flex-shrink-0">Add</button>
                            </div>
                        </form>
                    @endif
                </div>
            </div>

            <div class="card border-0 surface-sand">
                <div class="card-body p-4">
                    @if ($course->isPending())
                        <h2 class="h6 fw-semibold mb-3">Decision</h2>
                        <form method="POST" action="{{ route('admin.courses.approve', $course) }}" class="mb-4">
                            @csrf
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="bi bi-check-lg me-1"></i> Approve and publish
                            </button>
                        </form>

                        <form method="POST" action="{{ route('admin.courses.reject', $course) }}" novalidate>
                            @csrf
                            <label for="rejection_reason" class="form-label small fw-semibold">Or reject with a reason</label>
                            <textarea id="rejection_reason" name="rejection_reason" rows="4" maxlength="1000"
                                      class="form-control mb-2 @error('rejection_reason', 'rejectCourse') is-invalid @enderror"
                                      placeholder="What should the instructor change?">{{ old('rejection_reason') }}</textarea>
                            @error('rejection_reason', 'rejectCourse')
                                <div class="invalid-feedback d-block mb-2">{{ $message }}</div>
                            @enderror
                            <button type="submit" class="btn btn-outline-secondary w-100">Reject course</button>
                        </form>
                        <p class="small text-body-secondary mt-3 mb-0">The teaching team is notified either way and sees your reason if you reject.</p>
                    @elseif ($course->isRejected())
                        <h2 class="h6 fw-semibold mb-2">Rejected</h2>
                        <p class="small mb-0 lesson-content">{{ $course->rejection_reason }}</p>
                    @else
                        <h2 class="h6 fw-semibold mb-2">Approved</h2>
                        <p class="small text-body-secondary mb-0">This course is visible in the catalogue.</p>
                    @endif
                </div>
            </div>
            </div>
        </div>
    </div>
</x-layouts.panel>
