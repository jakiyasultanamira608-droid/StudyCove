<x-layouts.panel title="Reviews">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <ul class="nav pill-tabs mb-0">
            @foreach (['all' => 'All reviews', 'unanswered' => 'Waiting for a reply'] as $value => $label)
                <li class="nav-item">
                    <a href="{{ route('instructor.reviews.index', ['filter' => $value]) }}" @class(['nav-link', 'active' => $filter === $value])>
                        {{ $label }} <span class="opacity-75">({{ $counts[$value] }})</span>
                    </a>
                </li>
            @endforeach
        </ul>
        <div class="small text-body-secondary">
            Average rating across your courses:
            <x-star-rating :rating="$averageRating !== null ? (float) $averageRating : null" :count="$counts['all']" />
        </div>
    </div>

    @forelse ($reviews as $review)
        @php($bag = 'reply'.$review->id)
        <div class="card border-0 mb-3" id="review-{{ $review->id }}">
            <div class="card-body p-4">
                <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                    <x-avatar :user="$review->user" />
                    <div>
                        <div class="fw-semibold small">{{ $review->user->full_name }}</div>
                        <x-star-rating :rating="(float) $review->rating" />
                    </div>
                    <div class="ms-auto text-end small">
                        <a href="{{ route('courses.show', $review->course) }}#review-{{ $review->id }}" class="fw-semibold">{{ $review->course->title }}</a>
                        <div class="text-body-secondary">{{ $review->created_at->format('j M Y') }}</div>
                    </div>
                </div>

                @if ($review->comment)
                    <p class="mb-3">{{ $review->comment }}</p>
                @else
                    <p class="small text-body-secondary mb-3">No comment, rating only.</p>
                @endif

                <form method="POST" action="{{ route('instructor.reviews.reply', $review) }}" novalidate>
                    @csrf
                    @method('PUT')
                    <label for="reply-{{ $review->id }}" class="form-label small">
                        {{ $review->hasReply() ? 'Your reply (posted '.$review->replied_at->format('j M Y').')' : 'Reply to this review' }}
                    </label>
                    <textarea id="reply-{{ $review->id }}" name="reply" rows="2" maxlength="2000" required
                              class="form-control @error('reply', $bag) is-invalid @enderror">{{ $errors->$bag->any() ? old('reply') : $review->instructor_reply }}</textarea>
                    @error('reply', $bag)
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <button type="submit" class="btn {{ $review->hasReply() ? 'btn-light' : 'btn-primary' }} btn-sm mt-2">
                        {{ $review->hasReply() ? 'Update reply' : 'Post reply' }}
                    </button>
                </form>
            </div>
        </div>
    @empty
        <div class="card border-0">
            <div class="card-body text-center text-body-secondary p-5">
                <i class="bi bi-star fs-1 d-block mb-2"></i>
                {{ $filter === 'unanswered' ? 'Every review has a reply.' : 'No reviews yet. Students can review a course after completing every lesson.' }}
            </div>
        </div>
    @endforelse

    <div class="mt-4">{{ $reviews->links() }}</div>
</x-layouts.panel>
