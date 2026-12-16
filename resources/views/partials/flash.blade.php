@php
    $flashTypes = [
        'success' => 'bi-check-circle-fill',
        'info' => 'bi-info-circle-fill',
        'warning' => 'bi-exclamation-triangle-fill',
        'error' => 'bi-x-circle-fill',
    ];
@endphp

@foreach ($flashTypes as $type => $icon)
    @if (session($type))
        <div class="alert alert-{{ $type === 'error' ? 'danger' : $type }} alert-dismissible fade show d-flex align-items-start gap-2" role="alert">
            <i class="bi {{ $icon }} mt-1"></i>
            <div>{{ session($type) }}</div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
@endforeach
