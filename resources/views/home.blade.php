<x-layouts.app title="Learn from verified instructors">
    <section class="hero py-5">
        <div class="container py-lg-4">
            <div class="row align-items-center g-4">
                <div class="col-lg-7">
                    <h1 class="display-5 fw-bold mb-3">Learn from verified instructors, at your own pace.</h1>
                    <p class="lead mb-4">
                        Every course on {{ config('app.name') }} is reviewed before it is published.
                        Enroll, study lesson by lesson, submit your assignments and get graded feedback, all in one place.
                    </p>
                    <div class="d-flex flex-wrap gap-2">
                        @if (Route::has('courses.index'))
                            <a href="{{ route('courses.index') }}" class="btn btn-warning btn-lg fw-semibold">
                                <i class="bi bi-search me-1"></i> Browse courses
                            </a>
                        @endif
                        @guest
                            @if (Route::has('register'))
                                <a href="{{ route('register') }}" class="btn btn-outline-light btn-lg">Create a free account</a>
                            @endif
                        @endguest
                    </div>
                </div>
                <div class="col-lg-5 text-center d-none d-lg-block">
                    <i class="bi bi-journal-bookmark-fill" style="font-size: 9rem; color: var(--sc-accent);"></i>
                </div>
            </div>
        </div>
    </section>

    <section class="container py-5">
        <h2 class="h3 fw-bold text-center mb-4">How {{ config('app.name') }} works</h2>
        <div class="row g-4">
            <div class="col-md-4">
                <div class="card h-100 border-0 shadow-sm">
                    <div class="card-body p-4">
                        <div class="feature-icon d-inline-flex align-items-center justify-content-center mb-3">
                            <i class="bi bi-person-video3"></i>
                        </div>
                        <h3 class="h5 fw-semibold">Study lesson by lesson</h3>
                        <p class="text-body-secondary mb-0">
                            Read, watch and download each lesson, mark it complete, and always see how far you have come.
                        </p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card h-100 border-0 shadow-sm">
                    <div class="card-body p-4">
                        <div class="feature-icon d-inline-flex align-items-center justify-content-center mb-3">
                            <i class="bi bi-file-earmark-check"></i>
                        </div>
                        <h3 class="h5 fw-semibold">Submit work, get feedback</h3>
                        <p class="text-body-secondary mb-0">
                            Upload your assignments before the deadline and receive a grade and written feedback from your instructor.
                        </p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card h-100 border-0 shadow-sm">
                    <div class="card-body p-4">
                        <div class="feature-icon d-inline-flex align-items-center justify-content-center mb-3">
                            <i class="bi bi-shield-check"></i>
                        </div>
                        <h3 class="h5 fw-semibold">Reviewed courses only</h3>
                        <p class="text-body-secondary mb-0">
                            Instructors are verified and every course is approved by an administrator before students can see it.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="container pb-4">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4 p-lg-5 d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3">
                <div>
                    <h2 class="h4 fw-bold mb-1">Want to teach?</h2>
                    <p class="text-body-secondary mb-0">
                        Request instructor access, send us your application and CV, and start publishing courses once you are approved.
                    </p>
                </div>
                @if (Route::has('instructor.apply'))
                    <a href="{{ route('instructor.apply') }}" class="btn btn-primary btn-lg flex-shrink-0">Apply as instructor</a>
                @endif
            </div>
        </div>
    </section>
</x-layouts.app>
