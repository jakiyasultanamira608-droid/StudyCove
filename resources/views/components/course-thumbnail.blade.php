@props(['course'])

@if ($course->thumbnailUrl())
    <img src="{{ $course->thumbnailUrl() }}" alt="{{ $course->title }}" {{ $attributes->merge(['class' => 'course-thumb']) }}>
@else
    <div {{ $attributes->merge(['class' => 'course-thumb course-thumb-empty']) }} aria-hidden="true">
        <i class="bi bi-journal-richtext"></i>
    </div>
@endif
