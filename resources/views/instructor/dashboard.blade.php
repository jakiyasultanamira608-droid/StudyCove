<x-layouts.panel title="Instructor dashboard" :heading="'Hello, '.Str::before(auth()->user()->full_name, ' ')">
    <x-stat-cards :stats="$stats" />

    <div class="card border-0 surface-sky mt-4">
        <div class="card-body p-4 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
            <div>
                <h2 class="h5 fw-semibold mb-1">Your teaching space</h2>
                <p class="text-body-secondary mb-0">Courses, lessons and student submissions will appear here.</p>
            </div>
            @if (Route::has('instructor.courses.create'))
                <a href="{{ route('instructor.courses.create') }}" class="btn btn-primary">Create a course</a>
            @endif
        </div>
    </div>
</x-layouts.panel>
