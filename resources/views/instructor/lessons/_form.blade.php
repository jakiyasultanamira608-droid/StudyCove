{{-- Shared by the create and edit lesson pages. --}}
<div class="mb-3">
    <label for="title" class="form-label">Lesson title</label>
    <input type="text" id="title" name="title" value="{{ old('title', $lesson->title) }}"
           class="form-control @error('title') is-invalid @enderror" maxlength="255" required autofocus>
    @error('title')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="mb-3">
    <label for="content" class="form-label">Lesson content</label>
    <textarea id="content" name="content" rows="10"
              class="form-control @error('content') is-invalid @enderror" required>{{ old('content', $lesson->content) }}</textarea>
    <div class="form-text">The main text of the lesson. Line breaks are kept.</div>
    @error('content')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="mb-3">
    <label for="video_url" class="form-label">Video link <span class="text-body-secondary">(optional)</span></label>
    <input type="url" id="video_url" name="video_url" value="{{ old('video_url', $lesson->video_url) }}"
           class="form-control @error('video_url') is-invalid @enderror" placeholder="https://www.youtube.com/watch?v=…">
    @error('video_url')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="mb-4">
    <label for="attachment" class="form-label">File <span class="text-body-secondary">(optional)</span></label>
    @if ($lesson->attachment)
        <div class="d-flex flex-wrap align-items-center gap-3 mb-2 small">
            <a href="{{ route('lessons.attachment', $lesson) }}" target="_blank">
                <i class="bi {{ $lesson->attachmentIcon() }} me-1"></i>{{ $lesson->attachmentName() }}
            </a>
            <div class="form-check mb-0">
                <input class="form-check-input" type="checkbox" value="1" id="remove_attachment" name="remove_attachment">
                <label class="form-check-label" for="remove_attachment">Remove this file</label>
            </div>
        </div>
    @endif
    <input type="file" id="attachment" name="attachment" accept=".mp4,.webm,.mov,.pdf,.pptx,.docx"
           class="form-control @error('attachment') is-invalid @enderror">
    <div class="form-text">MP4, WEBM, MOV, PDF, PPTX or DOCX, up to 100 MB. Only you, administrators and students allowed to view this lesson can open it.</div>
    @error('attachment')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>
