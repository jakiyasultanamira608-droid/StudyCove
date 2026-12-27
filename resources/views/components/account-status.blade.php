@props(['user'])

@if ($user->is_active)
    <span {{ $attributes->merge(['class' => 'badge rounded-pill text-bg-success']) }}>Active</span>
@else
    <span {{ $attributes->merge(['class' => 'badge rounded-pill text-bg-secondary']) }}>Deactivated</span>
@endif
