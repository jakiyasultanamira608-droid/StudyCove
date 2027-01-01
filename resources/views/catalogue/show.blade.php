<x-layouts.app :title="$course->title">
    @php
        $user = auth()->user();
        $lessonCount = $course->lessons->count();
    @endphp

    <section class="container py-4 py-lg-5">
        <a href="{{ route('courses.index') }}" class="text-link-arrow small d-inline-block mb-3">
            <i class="bi bi-arrow-left"></i> All courses
        </a>

        @foreach (['enrollment', 'payment'] as $errorKey)
            @error($errorKey)
                <div class="alert alert-danger">{{ $message }}</div>
            @enderror
        @endforeach

        <div class="row g-4 g-lg-5">
            <div class="col-lg-8">
                <div class="small text-body-secondary mb-2">{{ $course->category->name }} · {{ $course->course_code }}</div>
                <h1 class="display-title mb-3" style="font-size: clamp(2rem, 4.5vw, 3rem);">{{ $course->title }}</h1>
                <div class="d-flex flex-wrap align-items-center gap-3 mb-4">
                    <x-star-rating :rating="$course->averageRating()" :count="$course->reviews_count" />
                    <span class="small text-body-secondary"><i class="bi bi-people me-1"></i>{{ $course->enrollments_count }} {{ Str::plural('student', $course->enrollments_count) }}</span>
                    <span class="small text-body-secondary"><i class="bi bi-collection-play me-1"></i>{{ $lessonCount }} {{ Str::plural('lesson', $lessonCount) }}</span>
                </div>

                <x-course-thumbnail :course="$course" class="mb-4" />

                <h2 class="h5 fw-semibold">About this course</h2>
                <p class="lesson-content mb-5">{{ $course->description }}</p>

                <h2 class="h5 fw-semibold mb-3">Lessons</h2>
                <div class="card border-0 mb-5">
                    <div class="card-body p-0">
                        @forelse ($course->lessons as $lesson)
                            <div class="lesson-row">
                                <span class="lesson-number">{{ $loop->iteration }}</span>
                                <span class="flex-grow-1">{{ $lesson->title }}</span>
                                @if ($completedLessonIds->contains($lesson->id))
                                    <i class="bi bi-check-circle-fill text-success" title="Completed"></i>
                                @elseif (! $course->isFree() && $loop->iteration <= \App\Models\Enrollment::PREVIEW_LESSONS)
                                    <span class="badge rounded-pill text-bg-light border">Free preview</span>
                                @elseif (! $course->isFree() && ! $enrollment?->isActive())
                                    <i class="bi bi-lock text-body-secondary" title="Unlocked after payment"></i>
                                @endif
                            </div>
                        @empty
                            <div class="p-4 text-body-secondary">Lessons are coming soon.</div>
                        @endforelse
                    </div>
                </div>

                <h2 class="h5 fw-semibold mb-3">{{ Str::plural('Your instructor', $course->instructors->count()) }}</h2>
                <div class="card border-0 mb-5">
                    @foreach ($course->instructors as $instructor)
                        <div class="card-body p-4 d-flex gap-3 @unless ($loop->last) border-bottom @endunless">
                            <x-avatar :user="$instructor" size="lg" />
                            <div>
                                <div class="fw-semibold">{{ $instructor->full_name }}</div>
                                @if ($instructor->instructorProfile)
                                    <div class="small text-body-secondary mb-2">
                                        {{ $instructor->instructorProfile->qualification }}, {{ $instructor->instructorProfile->institution }}
                                    </div>
                                @endif
                                @if ($instructor->bio)
                                    <p class="small mb-0">{{ $instructor->bio }}</p>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>

                <h2 class="h5 fw-semibold mb-3" id="reviews">Reviews</h2>

                @if ($canReview || $ownReview)
                    <x-review-form :course="$course" :review="$ownReview" />
                @elseif ($enrollment && $lessonCount > 0)
                    <p class="small text-body-secondary mb-4">
                        <i class="bi bi-star me-1"></i> Complete every lesson to review this course.
                    </p>
                @endif

                @forelse ($reviews as $review)
                    <div class="card border-0 mb-3" id="review-{{ $review->id }}">
                        <div class="card-body p-4">
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <x-avatar :user="$review->user" />
                                <div>
                                    <div class="fw-semibold small">{{ $review->user->full_name }}</div>
                                    <x-star-rating :rating="(float) $review->rating" />
                                </div>
                                <span class="ms-auto small text-body-secondary">{{ $review->created_at->format('j M Y') }}</span>
                            </div>
                            @if ($review->comment)
                                <p class="mb-0">{{ $review->comment }}</p>
                            @endif
                            @if ($review->instructor_reply)
                                <div class="surface-sand rounded-4 p-3 mt-3 small">
                                    <div class="fw-semibold mb-1">Reply from {{ $course->instructors->count() === 1 ? $course->instructorNames() : 'the instructors' }}</div>
                                    {{ $review->instructor_reply }}
                                </div>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="text-body-secondary">No reviews yet.</p>
                @endforelse
                {{ $reviews->fragment('reviews')->links() }}
            </div>

            <div class="col-lg-4">
                <div class="card border-0 sticky-lg-top" style="top: 6rem;">
                    <div class="card-body p-4">
                        <div class="font-serif fw-semibold mb-3" style="font-size: 2.25rem;">{{ $course->formattedPrice() }}</div>

                        @if ($enrollment?->isActive())
                            <div class="mb-3">
                                <div class="small text-body-secondary mb-1">Your progress</div>
                                <x-progress-bar :percent="$progress" />
                            </div>
                            <a href="{{ route('courses.learn', $course) }}" class="btn btn-primary w-100">
                                {{ $progress > 0 ? 'Continue learning' : 'Start learning' }}
                            </a>
                        @elseif ($enrollment?->isPending())
                            <div class="alert alert-warning small mb-3">
                                <i class="bi bi-hourglass-split me-1"></i>
                                Payment pending. You can open the first {{ \App\Models\Enrollment::PREVIEW_LESSONS }} lessons as a free preview.
                            </div>
                            @if (Route::has('checkout.show'))
                                <a href="{{ route('checkout.show', $course) }}" class="btn btn-primary w-100 mb-2">Complete payment</a>
                            @endif
                            <a href="{{ route('courses.learn', $course) }}" class="btn btn-light w-100">Open free preview</a>
                        @elseif ($user === null)
                            <a href="{{ route('login') }}" class="btn btn-primary w-100 mb-2">Sign in to enroll</a>
                            <p class="small text-body-secondary text-center mb-0">
                                New here? <a href="{{ route('register') }}" class="text-link-arrow">Create a free account</a>
                            </p>
                        @elseif ($user->can('enroll', $course))
                            <form method="POST" action="{{ route('courses.enroll', $course) }}">
                                @csrf
                                <button type="submit" class="btn btn-primary w-100">
                                    {{ $course->isFree() ? 'Enroll for free' : 'Enroll now' }}
                                </button>
                            </form>
                            @unless ($course->isFree())
                                <p class="small text-body-secondary text-center mt-2 mb-0">Try the first {{ \App\Models\Enrollment::PREVIEW_LESSONS }} lessons free before you pay.</p>
                            @endunless
                        @else
                            <p class="small text-body-secondary mb-0">
                                <i class="bi bi-info-circle me-1"></i> Only student accounts can enroll in courses.
                            </p>
                        @endif

                        <hr class="my-4">
                        <ul class="list-unstyled small mb-0">
                            <li class="mb-2"><i class="bi bi-collection-play me-2 text-primary"></i>{{ $lessonCount }} {{ Str::plural('lesson', $lessonCount) }}</li>
                            <li class="mb-2"><i class="bi bi-person-check me-2 text-primary"></i>Verified instructor</li>
                            <li><i class="bi bi-patch-check me-2 text-primary"></i>Reviewed by StudyCove</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </section>
</x-layouts.app>
