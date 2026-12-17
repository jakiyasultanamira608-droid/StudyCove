<x-layouts.panel title="Add lesson" heading="Add a lesson">
    <a href="{{ route('instructor.courses.show', $course) }}" class="text-link-arrow small d-inline-block mb-3">
        <i class="bi bi-arrow-left"></i> {{ $course->title }}
    </a>

    <div class="card border-0">
        <div class="card-body p-4 p-lg-5">
            <form method="POST" action="{{ route('instructor.courses.lessons.store', $course) }}" enctype="multipart/form-data" novalidate>
                @csrf

                @include('instructor.lessons._form')

                <button type="submit" class="btn btn-primary">Add lesson</button>
            </form>
        </div>
    </div>
</x-layouts.panel>
