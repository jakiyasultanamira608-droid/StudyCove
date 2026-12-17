<x-layouts.panel title="Edit lesson" heading="Edit lesson">
    <a href="{{ route('instructor.courses.show', $course) }}" class="text-link-arrow small d-inline-block mb-3">
        <i class="bi bi-arrow-left"></i> {{ $course->title }}
    </a>

    <div class="card border-0">
        <div class="card-body p-4 p-lg-5">
            <form method="POST" action="{{ route('instructor.courses.lessons.update', [$course, $lesson]) }}" enctype="multipart/form-data" novalidate>
                @csrf
                @method('PUT')

                @include('instructor.lessons._form')

                <button type="submit" class="btn btn-primary">Save lesson</button>
            </form>
        </div>
    </div>
</x-layouts.panel>
