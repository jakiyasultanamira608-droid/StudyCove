<x-layouts.panel title="My courses" heading="">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <h1 class="section-title mb-0">My courses</h1>
        <a href="{{ route('courses.index') }}" class="btn btn-light"><i class="bi bi-search me-1"></i> Browse courses</a>
    </div>

    @if ($enrollments->isEmpty())
        <div class="card border-0 surface-sand">
            <div class="card-body p-5 text-center">
                <i class="bi bi-journal-bookmark fs-1 d-block mb-2 text-body-secondary"></i>
                <h2 class="h5 fw-semibold">You have not enrolled in any course yet</h2>
                <p class="text-body-secondary mb-4">Find a course you like. Free courses open straight away.</p>
                <a href="{{ route('courses.index') }}" class="btn btn-primary">Browse courses</a>
            </div>
        </div>
    @else
        <div class="row g-4">
            @foreach ($enrollments as $enrollment)
                @php($course = $enrollment->course)
                <div class="col-md-6 col-xl-4">
                    <div class="card border-0 h-100">
                        <div class="p-2"><x-course-thumbnail :course="$course" /></div>
                        <div class="card-body pt-2 px-4 pb-4 d-flex flex-column">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                <span class="small text-body-secondary">{{ $course->category->name }}</span>
                                @if ($enrollment->isActive())
                                    <span class="badge rounded-pill text-bg-success">Active</span>
                                @else
                                    <span class="badge rounded-pill text-bg-warning">Payment pending</span>
                                @endif
                            </div>
                            <h2 class="h6 fw-semibold mb-1">{{ $course->title }}</h2>
                            <div class="small text-body-secondary mb-3">{{ $course->instructor->full_name }}</div>

                            <div class="mt-auto">
                                <x-progress-bar :percent="$progressByCourse[$course->id] ?? 0" class="mb-3" />
                                <div class="d-flex gap-2">
                                    <a href="{{ route('courses.learn', $course) }}" class="btn btn-primary btn-sm flex-grow-1">
                                        {{ $enrollment->isActive() ? (($progressByCourse[$course->id] ?? 0) > 0 ? 'Continue' : 'Start') : 'Free preview' }}
                                    </a>
                                    @if ($enrollment->isPending() && Route::has('checkout.show'))
                                        <a href="{{ route('checkout.show', $course) }}" class="btn btn-dark btn-sm flex-grow-1">Pay now</a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</x-layouts.panel>
