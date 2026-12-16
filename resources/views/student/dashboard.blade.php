<x-layouts.panel title="Student dashboard" :heading="'Hello, '.Str::before(auth()->user()->full_name, ' ')">
    <x-stat-cards :stats="$stats" />

    <div class="card border-0 surface-sand mt-4">
        <div class="card-body p-4 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
            <div>
                <h2 class="h5 fw-semibold mb-1">Keep learning</h2>
                <p class="text-body-secondary mb-0">Your courses, lessons and assignments will appear here.</p>
            </div>
            @if (Route::has('courses.index'))
                <a href="{{ route('courses.index') }}" class="btn btn-primary">Browse courses</a>
            @endif
        </div>
    </div>
</x-layouts.panel>
