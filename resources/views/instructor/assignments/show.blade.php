<x-layouts.panel :title="$assignment->title" :heading="$assignment->title">
    <a href="{{ route('instructor.courses.show', $course) }}#assignments" class="text-link-arrow small d-inline-block mb-3">
        <i class="bi bi-arrow-left"></i> {{ $course->title }}
    </a>

    <div class="card border-0 mb-4">
        <div class="card-body p-4">
            <div class="d-flex flex-wrap justify-content-between gap-3 mb-3">
                <div class="small text-body-secondary">
                    Lesson: {{ $assignment->lesson->title }}
                </div>
                <a href="{{ route('instructor.courses.assignments.edit', [$course, $assignment]) }}" class="btn btn-light btn-sm">
                    <i class="bi bi-pencil me-1"></i> Edit
                </a>
            </div>
            <p class="lesson-content mb-4">{{ $assignment->description }}</p>
            <div class="d-flex flex-wrap gap-4 small">
                <span><i class="bi bi-calendar-event me-1 text-primary"></i>Due {{ $assignment->formattedDueDate() }}
                    @unless ($assignment->isOpen()) <span class="badge rounded-pill text-bg-secondary ms-1">Closed</span> @endunless
                </span>
                <span><i class="bi bi-inbox me-1 text-primary"></i>{{ $submissions->count() }} of {{ $activeStudents }} active {{ Str::plural('student', $activeStudents) }} submitted</span>
                <span><i class="bi bi-check2-square me-1 text-primary"></i>{{ $submissions->filter->isGraded()->count() }} graded</span>
            </div>
        </div>
    </div>

    <h2 class="h5 fw-semibold mb-3">Submissions</h2>

    @forelse ($submissions as $submission)
        @php($bag = 'grade'.$submission->id)
        <div class="card border-0 mb-3" id="submission-{{ $submission->id }}">
            <div class="card-body p-4">
                <div class="row g-4">
                    <div class="col-lg-5">
                        <div class="d-flex align-items-center gap-2 mb-3">
                            <x-avatar :user="$submission->user" />
                            <div>
                                <div class="fw-semibold">{{ $submission->user->full_name }}</div>
                                <div class="small text-body-secondary">{{ $submission->user->email }}</div>
                            </div>
                        </div>
                        <a href="{{ route('submissions.file', $submission) }}" class="btn btn-light btn-sm mb-2">
                            <i class="bi {{ $submission->fileIcon() }} me-1"></i> {{ $submission->fileName() }}
                        </a>
                        <div class="small text-body-secondary">
                            Submitted {{ $submission->submitted_at->format('j M Y, g:i A') }}
                            @if ($submission->submitted_at->gt($assignment->due_date))
                                <span class="badge rounded-pill text-bg-warning ms-1">Late</span>
                            @endif
                        </div>
                        @if ($submission->isGraded())
                            <div class="small text-body-secondary mt-1">Graded {{ $submission->graded_at->format('j M Y, g:i A') }}</div>
                        @endif
                    </div>
                    <div class="col-lg-7">
                        <form method="POST" action="{{ route('instructor.submissions.grade', $submission) }}" novalidate>
                            @csrf
                            @method('PUT')
                            <div class="row g-3">
                                <div class="col-sm-4">
                                    <label for="grade-{{ $submission->id }}" class="form-label small">Grade (0–100)</label>
                                    <input type="number" id="grade-{{ $submission->id }}" name="grade" min="0" max="100" step="0.01"
                                           value="{{ $errors->$bag->any() ? old('grade') : $submission->formattedGrade() }}"
                                           class="form-control @error('grade', $bag) is-invalid @enderror" required>
                                    @error('grade', $bag)
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="col-sm-8">
                                    <label for="feedback-{{ $submission->id }}" class="form-label small">Feedback <span class="text-body-secondary">(optional)</span></label>
                                    <textarea id="feedback-{{ $submission->id }}" name="feedback" rows="3" maxlength="2000"
                                              class="form-control @error('feedback', $bag) is-invalid @enderror">{{ $errors->$bag->any() ? old('feedback') : $submission->feedback }}</textarea>
                                    @error('feedback', $bag)
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            <button type="submit" class="btn {{ $submission->isGraded() ? 'btn-light' : 'btn-primary' }} btn-sm mt-3">
                                {{ $submission->isGraded() ? 'Update grade' : 'Save grade' }}
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    @empty
        <div class="card border-0">
            <div class="card-body text-center text-body-secondary p-5">
                <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                No one has submitted this assignment yet.
            </div>
        </div>
    @endforelse
</x-layouts.panel>
