@props(['user', 'size' => null])

@php
    $sizeClass = $size === 'lg' ? 'avatar-lg' : '';
@endphp

@if ($user->profilePictureUrl())
    <img src="{{ $user->profilePictureUrl() }}" alt="{{ $user->full_name }}" {{ $attributes->merge(['class' => "avatar {$sizeClass}"]) }}>
@else
    <span {{ $attributes->merge(['class' => "avatar {$sizeClass}"]) }} aria-hidden="true">{{ $user->initials() }}</span>
@endif
