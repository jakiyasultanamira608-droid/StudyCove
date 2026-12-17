@props(['course'])

{{-- Catalogue card for an approved course. Expects instructor, category, ratings and lessons_count loaded. --}}
<div class="card border-0 h-100 course-card position-relative">
    <div class="p-2">
        <x-course-thumbnail :course="$course" />
    </div>
    <div class="card-body pt-2 px-4 pb-4 d-flex flex-column">
        <div class="small text-body-secondary mb-1">{{ $course->category->name }}</div>
        <h3 class="h6 fw-semibold mb-1">
            <a href="{{ route('courses.show', $course) }}" class="stretched-link text-body text-decoration-none">{{ $course->title }}</a>
        </h3>
        <div class="small text-body-secondary mb-3">{{ $course->instructor->full_name }}</div>
        <div class="mt-auto d-flex justify-content-between align-items-center small">
            <x-star-rating :rating="$course->averageRating()" :count="$course->reviews_count" />
            <span class="fw-semibold fs-6">{{ $course->formattedPrice() }}</span>
        </div>
    </div>
</div>
