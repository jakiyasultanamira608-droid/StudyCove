@props(['rating' => null, 'count' => null])

@if ($rating === null)
    <span {{ $attributes->merge(['class' => 'text-body-secondary small']) }}>No ratings yet</span>
@else
    <span {{ $attributes->merge(['class' => 'star-rating']) }} title="{{ number_format($rating, 1) }} out of 5">
        <span class="fw-semibold">{{ number_format($rating, 1) }}</span>
        @for ($star = 1; $star <= 5; $star++)
            <i class="bi {{ $rating >= $star ? 'bi-star-fill' : ($rating >= $star - 0.5 ? 'bi-star-half' : 'bi-star') }}" aria-hidden="true"></i>
        @endfor
        @if ($count !== null)
            <span class="text-body-secondary">({{ $count }})</span>
        @endif
    </span>
@endif
