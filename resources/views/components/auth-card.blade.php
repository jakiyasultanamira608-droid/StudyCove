@props(['title', 'subtitle' => null, 'wide' => false])

<x-layouts.app :title="$title">
    <section class="container py-5">
        <div @class(['auth-card', 'auth-card-wide' => $wide])>
            <div class="text-center mb-4">
                <h1 class="section-title mb-2">{{ $title }}</h1>
                @if ($subtitle)
                    <p class="text-body-secondary mb-0">{{ $subtitle }}</p>
                @endif
            </div>

            <div class="card border-0">
                <div class="card-body p-4 p-sm-5">
                    {{ $slot }}
                </div>
            </div>

            @isset($footer)
                <p class="text-center text-body-secondary mt-4 mb-0">{{ $footer }}</p>
            @endisset
        </div>
    </section>
</x-layouts.app>
