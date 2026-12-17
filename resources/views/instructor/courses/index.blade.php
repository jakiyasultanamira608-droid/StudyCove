<x-layouts.panel title="My courses" heading="">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <h1 class="section-title mb-0">My courses</h1>
        <a href="{{ route('instructor.courses.create') }}" class="btn btn-primary">
            <i class="bi bi-plus-lg me-1"></i> New course
        </a>
    </div>

    @if ($courses->isEmpty())
        <div class="card border-0 surface-sand">
            <div class="card-body p-5 text-center">
                <i class="bi bi-journal-plus fs-1 d-block mb-2 text-body-secondary"></i>
                <h2 class="h5 fw-semibold">You have no courses yet</h2>
                <p class="text-body-secondary mb-4">Create your first course. An administrator reviews it before students can see it.</p>
                <a href="{{ route('instructor.courses.create') }}" class="btn btn-primary">Create a course</a>
            </div>
        </div>
    @else
        <div class="row g-4">
            @foreach ($courses as $course)
                <div class="col-md-6 col-xl-4">
                    <div class="card border-0 h-100 course-card position-relative">
                        <div class="p-2">
                            <x-course-thumbnail :course="$course" />
                        </div>
                        <div class="card-body pt-2 px-4 pb-4 d-flex flex-column">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <span class="small text-body-secondary">{{ $course->course_code }} · {{ $course->category->name }}</span>
                                <x-course-status :course="$course" />
                            </div>
                            <h2 class="h6 fw-semibold mb-3">
                                <a href="{{ route('instructor.courses.show', $course) }}" class="stretched-link text-body text-decoration-none">{{ $course->title }}</a>
                            </h2>
                            <div class="mt-auto d-flex justify-content-between small text-body-secondary">
                                <span><i class="bi bi-collection-play me-1"></i>{{ $course->lessons_count }} {{ Str::plural('lesson', $course->lessons_count) }}</span>
                                <span class="fw-semibold text-body">{{ $course->formattedPrice() }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-4">{{ $courses->links() }}</div>
    @endif
</x-layouts.panel>
