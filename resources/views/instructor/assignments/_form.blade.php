{{-- Shared by the create and edit assignment pages. --}}
<div class="mb-3">
    <label for="lesson_id" class="form-label">Lesson</label>
    <select id="lesson_id" name="lesson_id" class="form-select @error('lesson_id') is-invalid @enderror" required>
        <option value="">Choose a lesson…</option>
        @foreach ($course->lessons as $lesson)
            <option value="{{ $lesson->id }}" @selected((int) old('lesson_id', $assignment->lesson_id) === $lesson->id)>
                {{ $loop->iteration }}. {{ $lesson->title }}
            </option>
        @endforeach
    </select>
    @error('lesson_id')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="mb-3">
    <label for="title" class="form-label">Assignment title</label>
    <input type="text" id="title" name="title" value="{{ old('title', $assignment->title) }}"
           class="form-control @error('title') is-invalid @enderror" maxlength="255" required>
    @error('title')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="mb-3">
    <label for="description" class="form-label">Instructions</label>
    <textarea id="description" name="description" rows="6"
              class="form-control @error('description') is-invalid @enderror" required>{{ old('description', $assignment->description) }}</textarea>
    <div class="form-text">Tell students what to do and what file to hand in.</div>
    @error('description')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="mb-4" style="max-width: 20rem;">
    <label for="due_date" class="form-label">Due date and time</label>
    <input type="datetime-local" id="due_date" name="due_date"
           value="{{ old('due_date', $assignment->due_date?->format('Y-m-d\TH:i')) }}"
           class="form-control @error('due_date') is-invalid @enderror" required>
    <div class="form-text">Bangladesh time. Submissions close at this moment.</div>
    @error('due_date')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>
