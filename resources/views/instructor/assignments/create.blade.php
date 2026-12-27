<x-layouts.panel title="Add assignment" heading="Add an assignment">
    <a href="{{ route('instructor.courses.show', $course) }}#assignments" class="text-link-arrow small d-inline-block mb-3">
        <i class="bi bi-arrow-left"></i> {{ $course->title }}
    </a>

    <div class="card border-0">
        <div class="card-body p-4 p-lg-5">
            <form method="POST" action="{{ route('instructor.courses.assignments.store', $course) }}" novalidate>
                @csrf

                @include('instructor.assignments._form')

                <button type="submit" class="btn btn-primary">Add assignment</button>
            </form>
        </div>
    </div>
</x-layouts.panel>
