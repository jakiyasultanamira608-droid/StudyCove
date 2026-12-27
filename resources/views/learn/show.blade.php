<x-layouts.app :title="$lesson->title.' | '.$course->title">
    <section class="container py-4">
        <div class="row g-4">
            {{-- Lesson list --}}
            <aside class="col-lg-4 col-xl-3 order-2 order-lg-1">
                <div class="card border-0 sticky-lg-top" style="top: 6rem;">
                    <div class="card-body p-3">
                        <a href="{{ route('courses.show', $course) }}" class="text-link-arrow small d-inline-block px-2 mb-2">
                            <i class="bi bi-arrow-left"></i> Course page
                        </a>
                        <div class="fw-semibold px-2 mb-2">{{ $course->title }}</div>
                        @if ($enrollment)
                            <div class="px-2 mb-3"><x-progress-bar :percent="$progress" /></div>
                        @endif

                        <nav class="lesson-nav d-flex flex-column gap-1" aria-label="Lessons">
                            @foreach ($lessons as $item)
                                @php
                                    $isOpen = $openLessonIds->contains($item->id);
                                    $isCurrent = $item->id === $lesson->id;
                                    $isDone = $completedIds->contains($item->id);
                                @endphp
                                @if ($isOpen)
                                    <a href="{{ route('courses.lessons.show', [$course, $item]) }}"
                                       @class(['lesson-nav-item', 'active' => $isCurrent])
                                       @if ($isCurrent) aria-current="page" @endif>
                                        <span class="lesson-state">
                                            @if ($isDone)
                                                <i class="bi bi-check-circle-fill {{ $isCurrent ? '' : 'text-success' }}"></i>
                                            @else
                                                {{ $loop->iteration }}
                                            @endif
                                        </span>
                                        <span class="text-truncate">{{ $item->title }}</span>
                                    </a>
                                @else
                                    <span class="lesson-nav-item locked" title="Unlocked after payment">
                                        <span class="lesson-state"><i class="bi bi-lock"></i></span>
                                        <span class="text-truncate">{{ $item->title }}</span>
                                    </span>
                                @endif
                            @endforeach
                        </nav>

                        @if ($enrollment?->isPending())
                            <div class="surface-sand rounded-4 p-3 mt-3 small">
                                <div class="fw-semibold mb-1"><i class="bi bi-unlock me-1"></i> Free preview</div>
                                Complete the payment to unlock every lesson.
                                @if (Route::has('checkout.show'))
                                    <a href="{{ route('checkout.show', $course) }}" class="btn btn-primary btn-sm w-100 mt-2">Complete payment</a>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>
            </aside>

            {{-- Lesson content --}}
            <div class="col-lg-8 col-xl-9 order-1 order-lg-2">
                <div class="card border-0">
                    <div class="card-body p-4 p-lg-5">
                        <div class="small text-body-secondary mb-2">Lesson {{ $number }} of {{ $lessons->count() }}</div>
                        <h1 class="section-title mb-4">{{ $lesson->title }}</h1>

                        @if ($lesson->youtubeEmbedUrl())
                            <div class="video-frame mb-4">
                                <iframe src="{{ $lesson->youtubeEmbedUrl() }}" title="{{ $lesson->title }}" loading="lazy"
                                        allow="accelerometer; encrypted-media; gyroscope; picture-in-picture" allowfullscreen
                                        referrerpolicy="strict-origin-when-cross-origin"></iframe>
                            </div>
                        @elseif ($lesson->attachmentIsVideo())
                            <div class="video-frame mb-4">
                                <video controls preload="metadata" src="{{ route('lessons.attachment', $lesson) }}"></video>
                            </div>
                        @endif

                        <div class="lesson-content mb-4">{{ $lesson->content }}</div>

                        @if (($lesson->video_url && ! $lesson->youtubeEmbedUrl()) || $lesson->attachment)
                            <div class="d-flex flex-wrap gap-2 mb-4">
                                @if ($lesson->video_url && ! $lesson->youtubeEmbedUrl())
                                    <a href="{{ $lesson->video_url }}" target="_blank" rel="noopener noreferrer" class="btn btn-light">
                                        <i class="bi bi-play-circle me-1"></i> Watch the video
                                    </a>
                                @endif
                                @if ($lesson->attachment)
                                    <a href="{{ route('lessons.attachment', $lesson) }}" target="_blank" class="btn btn-light">
                                        <i class="bi {{ $lesson->attachmentIcon() }} me-1"></i> {{ $lesson->attachmentName() }}
                                    </a>
                                @endif
                            </div>
                        @endif

                        @if ($assignments->isNotEmpty())
                            <h2 class="h5 fw-semibold mt-5 mb-3"><i class="bi bi-clipboard me-1 text-primary"></i> {{ Str::plural('Assignment', $assignments->count()) }}</h2>
                            @foreach ($assignments as $assignment)
                                <x-assignment-card :assignment="$assignment" :submission="$submissions->get($assignment->id)"
                                                   :can-submit="$canSubmit" :is-student="(bool) $enrollment" />
                            @endforeach
                        @endif

                        <hr class="my-4">

                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                            @if ($previousLesson && $openLessonIds->contains($previousLesson->id))
                                <a href="{{ route('courses.lessons.show', [$course, $previousLesson]) }}" class="btn btn-light">
                                    <i class="bi bi-arrow-left me-1"></i> Previous
                                </a>
                            @else
                                <span></span>
                            @endif

                            <div class="d-flex flex-wrap gap-2">
                                @if ($enrollment)
                                    <form method="POST" action="{{ route('courses.lessons.complete', [$course, $lesson]) }}">
                                        @csrf
                                        <input type="hidden" name="completed" value="{{ $isCompleted ? 0 : 1 }}">
                                        @if ($isCompleted)
                                            <button type="submit" class="btn btn-outline-secondary">
                                                <i class="bi bi-check-circle-fill text-success me-1"></i> Completed · undo
                                            </button>
                                        @else
                                            <button type="submit" class="btn btn-primary">
                                                <i class="bi bi-check-lg me-1"></i> Mark as complete
                                            </button>
                                        @endif
                                    </form>
                                @endif

                                @if ($nextLesson && $openLessonIds->contains($nextLesson->id))
                                    <a href="{{ route('courses.lessons.show', [$course, $nextLesson]) }}" class="btn btn-dark">
                                        Next <i class="bi bi-arrow-right ms-1"></i>
                                    </a>
                                @endif
                            </div>
                        </div>

                        @if ($enrollment?->isActive() && $progress === 100)
                            <div class="alert alert-success d-flex flex-wrap align-items-center justify-content-between gap-2 mt-4 mb-0">
                                <span><i class="bi bi-trophy me-1"></i> You completed every lesson of this course.</span>
                                <a href="{{ route('courses.show', $course) }}#your-review" class="btn btn-sm btn-success">Rate this course</a>
                            </div>
                        @endif

                        @unless ($enrollment)
                            <p class="small text-body-secondary mt-3 mb-0">
                                <i class="bi bi-eye me-1"></i> You are previewing this lesson as {{ auth()->user()->isAdmin() ? 'an administrator' : 'the instructor' }}.
                            </p>
                        @endunless
                    </div>
                </div>
            </div>
        </div>
    </section>
</x-layouts.app>
