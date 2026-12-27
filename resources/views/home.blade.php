<x-layouts.app title="Learn at your own pace">
    {{-- Hero --}}
    <section class="hero text-center">
        <div class="container">
            <h1 class="display-title mb-4">
                Learn from verified instructors,<br>
                <em>at your own pace</em>
            </h1>
            <p class="lead-muted mx-auto mb-5" style="max-width: 38rem;">
                Every course is reviewed before it is published. Study lesson by lesson,
                submit your work, and get a real grade with feedback from your instructor.
            </p>
            <div class="d-flex flex-column flex-sm-row justify-content-center gap-3">
                @if (Route::has('courses.index'))
                    <a href="{{ route('courses.index') }}" class="btn btn-primary btn-lg">Browse courses</a>
                @else
                    <a href="{{ route('register') }}" class="btn btn-primary btn-lg">Start learning</a>
                @endif
                @auth
                    <a href="{{ route('dashboard') }}" class="btn btn-light btn-lg">Go to my dashboard</a>
                @else
                    <a href="{{ route('instructor.apply') }}" class="btn btn-light btn-lg">I want to teach</a>
                @endauth
            </div>
            <div class="d-flex flex-wrap justify-content-center gap-4 mt-5 small text-body-secondary">
                <span><i class="bi bi-patch-check text-primary me-1"></i> Reviewed courses</span>
                <span><i class="bi bi-person-check text-primary me-1"></i> Verified instructors</span>
                <span><i class="bi bi-chat-square-text text-primary me-1"></i> Graded feedback</span>
            </div>
        </div>

        {{-- Preview strip: small illustrations of what students see inside StudyCove --}}
        <div class="preview-strip" aria-hidden="true">
            <div class="preview-card text-start">
                <div class="preview-label">Your progress</div>
                <div class="fw-semibold mb-1">Web Development Basics</div>
                <div class="small text-body-secondary mb-3">Lesson 3 of 8</div>
                <div class="mini-progress mb-2"><span style="width: 38%"></span></div>
                <div class="small fw-semibold text-primary">38% complete</div>
                <ul class="list-unstyled small mt-3 mb-0">
                    <li class="mb-1"><i class="bi bi-check-circle-fill text-primary me-1"></i> HTML structure</li>
                    <li class="mb-1"><i class="bi bi-check-circle-fill text-primary me-1"></i> Styling with CSS</li>
                    <li><i class="bi bi-circle me-1 text-body-tertiary"></i> Responsive layouts</li>
                </ul>
            </div>
            <div class="preview-card text-start">
                <div class="preview-label">Assignment</div>
                <div class="fw-semibold mb-3">Build a landing page</div>
                <div class="d-flex align-items-center gap-2 p-2 rounded-4 surface-sand mb-3">
                    <i class="bi bi-file-earmark-pdf fs-4 text-danger"></i>
                    <div>
                        <div class="small fw-semibold">landing-page.pdf</div>
                        <div class="small text-body-secondary">Submitted</div>
                    </div>
                </div>
                <div class="small text-body-secondary"><i class="bi bi-calendar-event me-1"></i> Due Friday, 11:59 PM</div>
            </div>
            <div class="preview-card text-start">
                <div class="preview-label">Your grade</div>
                <div class="d-flex align-items-center gap-3 mb-3">
                    <span class="grade-badge">87</span>
                    <div class="small text-body-secondary">out of 100</div>
                </div>
                <div class="chat-bubble from-instructor small">Clear structure and clean code. Add alt text to your images next time.</div>
            </div>
            <div class="preview-card text-start">
                <div class="preview-label">Course status</div>
                <div class="fw-semibold mb-2">Data Analysis with Python</div>
                <span class="badge rounded-pill text-bg-success mb-3"><i class="bi bi-check2 me-1"></i>Approved</span>
                <div class="small text-body-secondary">Reviewed by an administrator before it went live in the catalogue.</div>
            </div>
        </div>
    </section>

    {{-- Featured courses, best rated first (FR-10) --}}
    @if ($featuredCourses->isNotEmpty())
        <section class="container py-5">
            <div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4">
                <div>
                    <h2 class="section-title mb-1">Featured courses</h2>
                    <p class="text-body-secondary mb-0">The highest rated courses on StudyCove right now.</p>
                </div>
                <a href="{{ route('courses.index') }}" class="text-link-arrow">See all courses <i class="bi bi-arrow-right"></i></a>
            </div>
            <div class="row g-4">
                @foreach ($featuredCourses as $course)
                    <div class="col-sm-6 col-lg-4">
                        <x-course-card :course="$course" />
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Learn / teach segmented sections: an introduction for visitors only --}}
    @guest
    <section class="container py-5 my-lg-4 text-center" id="teach">
        <h2 class="section-title mb-4">One place to learn and to teach</h2>

        <ul class="nav pill-tabs mb-5" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" data-bs-toggle="pill" data-bs-target="#tab-learn" type="button" role="tab" aria-controls="tab-learn" aria-selected="true">I want to learn</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" data-bs-toggle="pill" data-bs-target="#tab-teach" type="button" role="tab" aria-controls="tab-teach" aria-selected="false">I want to teach</button>
            </li>
        </ul>

        <div class="tab-content text-start">
            <div class="tab-pane fade show active" id="tab-learn" role="tabpanel">
                <div class="row g-4">
                    @foreach ([
                        ['Find a course', 'Search the catalogue or filter by category. Every course you see has been approved.'],
                        ['Try before you pay', 'The first two lessons of every paid course are free, so you know what you are getting.'],
                        ['Learn and get graded', 'Mark lessons complete, submit assignments, and receive a grade with written feedback.'],
                    ] as $index => [$heading, $text])
                        <div class="col-md-4">
                            <div class="card h-100 border-0">
                                <div class="card-body p-4">
                                    <span class="step-number mb-3">{{ $index + 1 }}</span>
                                    <h3 class="h5 fw-semibold">{{ $heading }}</h3>
                                    <p class="text-body-secondary mb-0">{{ $text }}</p>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="tab-pane fade" id="tab-teach" role="tabpanel">
                <div class="row g-4">
                    @foreach ([
                        ['Request access', 'Ask to teach with your email address. An administrator reviews every request.'],
                        ['Send your application', 'Verify your invitation code, then share your qualifications, experience and CV.'],
                        ['Publish your courses', 'Once approved, create courses with lessons and assignments, and grade your students.'],
                    ] as $index => [$heading, $text])
                        <div class="col-md-4">
                            <div class="card h-100 border-0">
                                <div class="card-body p-4">
                                    <span class="step-number mb-3">{{ $index + 1 }}</span>
                                    <h3 class="h5 fw-semibold">{{ $heading }}</h3>
                                    <p class="text-body-secondary mb-0">{{ $text }}</p>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>
    @endguest

    {{-- Feature: feedback --}}
    <section class="container py-5">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <div class="feature-visual surface-sand" aria-hidden="true">
                    <div class="inner">
                        <div class="text-end mb-3">
                            <span class="chat-bubble from-student">I uploaded my report for Lesson 4.</span>
                        </div>
                        <div class="d-flex align-items-start gap-2">
                            <span class="avatar flex-shrink-0">IN</span>
                            <div>
                                <span class="chat-bubble from-instructor mb-2">Great analysis. Your charts need axis labels.</span>
                                <div class="small text-body-secondary mt-2">Grade: <strong class="text-body">92 / 100</strong></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <h2 class="section-title mb-3">Real feedback, not just a score</h2>
                <p class="lead-muted mb-4">
                    Submit your assignment files before the deadline. Your instructor grades each one from 0 to 100
                    and tells you what went well and what to improve. We even remind you before a deadline if you
                    have not submitted yet.
                </p>
            </div>
        </div>
    </section>

    {{-- Feature: progress --}}
    <section class="container py-5">
        <div class="row align-items-center g-5 flex-lg-row-reverse">
            <div class="col-lg-6">
                <div class="feature-visual surface-sky" aria-hidden="true">
                    <div class="inner">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="fw-semibold">My courses</span>
                            <span class="small text-body-secondary">This week</span>
                        </div>
                        @foreach ([['UI Design Fundamentals', 75], ['Spoken English Practice', 40], ['Startup Business Planning', 100]] as [$course, $percent])
                            <div class="mb-3">
                                <div class="d-flex justify-content-between small mb-1">
                                    <span>{{ $course }}</span>
                                    <span class="fw-semibold">{{ $percent }}%</span>
                                </div>
                                <div class="mini-progress"><span style="width: {{ $percent }}%"></span></div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <h2 class="section-title mb-3">Always know where you are</h2>
                <p class="lead-muted mb-4">
                    Lessons open in order, and every lesson you finish moves your progress forward. Your dashboard
                    shows each course, upcoming deadlines and your latest grades in one place.
                </p>
            </div>
        </div>
    </section>

    {{-- Closing call to action: visitors only, signed-in users already have an account --}}
    @guest
    <section class="container py-5">
        <div class="card border-0 text-center">
            <div class="card-body p-5">
                <h2 class="section-title mb-3">Ready to start <em>learning</em>?</h2>
                <p class="lead-muted mb-4">Create a free account in a minute. You only pay for the courses you choose.</p>
                <div class="d-flex flex-column flex-sm-row justify-content-center gap-3">
                    <a href="{{ route('register') }}" class="btn btn-primary btn-lg">Create a free account</a>
                    <a href="{{ route('login') }}" class="btn btn-light btn-lg">I already have an account</a>
                </div>
            </div>
        </div>
    </section>
    @endguest
</x-layouts.app>
