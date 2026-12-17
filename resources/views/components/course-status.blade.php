@props(['course'])

<span {{ $attributes->merge(['class' => 'badge rounded-pill text-bg-'.$course->statusColor()]) }}>{{ $course->statusLabel() }}</span>
