@props(['course', 'review' => null])

@php($rating = (int) old('rating', $review?->rating))

<div class="card border-0 mb-4" id="your-review">
    <div class="card-body p-4">
        <h3 class="h6 fw-semibold mb-1">{{ $review ? 'Your review' : 'You finished this course. How was it?' }}</h3>
        <p class="small text-body-secondary mb-3">{{ $review ? 'You can change your rating or comment at any time.' : 'Your rating helps other students choose.' }}</p>

        <form method="POST" action="{{ route('reviews.save', $course) }}" novalidate>
            @csrf
            @method('PUT')

            <fieldset class="mb-3">
                <legend class="form-label small mb-1">Rating</legend>
                <div class="star-picker" role="radiogroup" aria-label="Rating">
                    @foreach ([5, 4, 3, 2, 1] as $value)
                        <input type="radio" class="btn-check" name="rating" id="rating-{{ $value }}" value="{{ $value }}" @checked($rating === $value) required>
                        <label for="rating-{{ $value }}" title="{{ $value }} {{ Str::plural('star', $value) }}">
                            <i class="bi bi-star-fill"></i><span class="visually-hidden">{{ $value }} {{ Str::plural('star', $value) }}</span>
                        </label>
                    @endforeach
                </div>
                @error('rating', 'review')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
            </fieldset>

            <div class="mb-3">
                <label for="comment" class="form-label small">Comment <span class="text-body-secondary">(optional)</span></label>
                <textarea id="comment" name="comment" rows="3" maxlength="2000"
                          class="form-control @error('comment', 'review') is-invalid @enderror"
                          placeholder="What did you like? What could be better?">{{ old('comment', $review?->comment) }}</textarea>
                @error('comment', 'review')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <button type="submit" class="btn btn-primary btn-sm">{{ $review ? 'Update review' : 'Post review' }}</button>
        </form>
    </div>
</div>
