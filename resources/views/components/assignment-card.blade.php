@props(['assignment', 'submission' => null, 'canSubmit' => false, 'isStudent' => false])

@php
    $bag = 'submit'.$assignment->id;
    $isOpen = $assignment->isOpen();
    $isGraded = $submission?->isGraded() === true;
@endphp

<div class="assignment-card mb-3" id="assignment-{{ $assignment->id }}">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
        <h3 class="h6 fw-semibold mb-0">{{ $assignment->title }}</h3>
        @if ($isGraded)
            <span class="badge rounded-pill text-bg-success">Graded</span>
        @elseif ($submission)
            <span class="badge rounded-pill text-bg-primary">Submitted</span>
        @elseif (! $isOpen)
            <span class="badge rounded-pill text-bg-secondary">Closed</span>
        @endif
    </div>

    <p class="lesson-content small mb-2">{{ $assignment->description }}</p>
    <div @class(['small mb-3', 'text-danger' => ! $isOpen && ! $submission, 'text-body-secondary' => $isOpen || $submission])>
        <i class="bi bi-calendar-event me-1"></i>Due {{ $assignment->formattedDueDate() }}
        @if ($isOpen)
            <span class="text-body-secondary">({{ $assignment->due_date->diffForHumans() }})</span>
        @endif
    </div>

    @if ($isGraded)
        <div class="d-flex align-items-center gap-3 mb-2">
            <span class="grade-badge">{{ $submission->formattedGrade() }}</span>
            <div class="small text-body-secondary">out of 100</div>
        </div>
        @if ($submission->feedback)
            <div class="chat-bubble from-instructor small mb-2">{{ $submission->feedback }}</div>
        @endif
    @endif

    @if ($submission)
        <a href="{{ route('submissions.file', $submission) }}" class="small d-inline-flex align-items-center gap-1 mb-2">
            <i class="bi {{ $submission->fileIcon() }}"></i> {{ $submission->fileName() }}
        </a>
        <div class="small text-body-secondary mb-2">Submitted {{ $submission->submitted_at->format('j M Y, g:i A') }}</div>
    @endif

    @if (! $isStudent)
        {{-- The instructor or an administrator previewing the lesson. --}}
    @elseif (! $canSubmit)
        <div class="small text-body-secondary"><i class="bi bi-lock me-1"></i> Complete the payment to hand in assignments.</div>
    @elseif ($isGraded)
        <div class="small text-body-secondary">Your work has been graded, so the file can no longer be replaced.</div>
    @elseif (! $isOpen)
        <div class="small text-body-secondary">
            {{ $submission ? 'Submissions are closed. Your instructor will grade your work soon.' : 'Submissions closed at the due date.' }}
        </div>
    @else
        <form method="POST" action="{{ route('assignments.submit', $assignment) }}" enctype="multipart/form-data" class="mt-2" novalidate>
            @csrf
            <label for="file-{{ $assignment->id }}" class="form-label small mb-1">{{ $submission ? 'Replace your file' : 'Your file' }}</label>
            <div class="d-flex flex-column flex-sm-row gap-2">
                <input type="file" id="file-{{ $assignment->id }}" name="file" required
                       accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.zip,.txt,.jpg,.jpeg,.png"
                       class="form-control form-control-sm @error('file', $bag) is-invalid @enderror">
                <button type="submit" class="btn btn-primary btn-sm text-nowrap">{{ $submission ? 'Replace file' : 'Submit' }}</button>
            </div>
            @error('file', $bag)
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
            <div class="form-text">PDF, Word, PowerPoint, Excel, ZIP, TXT, JPG or PNG, up to 10 MB. You can replace it until the due date.</div>
        </form>
    @endif
</div>
