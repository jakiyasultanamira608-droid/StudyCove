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
                        <span><i class="bi bi-person me-1"></i>{{ $course->instructor->full_name }}</span>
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
            <div class="card border-0 surface-sand sticky-xl-top" style="top: 6rem;">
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
                        <p class="small text-body-secondary mt-3 mb-0">The instructor is notified either way, and sees your reason if you reject.</p>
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
</x-layouts.panel>
