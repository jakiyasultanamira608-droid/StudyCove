<x-layouts.panel title="Edit course" :heading="'Edit '.$course->title">
    <a href="{{ route('instructor.courses.show', $course) }}" class="text-link-arrow small d-inline-block mb-3">
        <i class="bi bi-arrow-left"></i> Back to course
    </a>

    @if ($course->isRejected())
        <div class="alert alert-warning">
            <i class="bi bi-arrow-repeat me-1"></i>
            Saving your changes sends this course back to the administrator for review.
        </div>
    @endif

    <div class="card border-0">
        <div class="card-body p-4 p-lg-5">
            <form method="POST" action="{{ route('instructor.courses.update', $course) }}" enctype="multipart/form-data" novalidate>
                @csrf
                @method('PUT')

                @include('instructor.courses._form')

                <button type="submit" class="btn btn-primary">
                    {{ $course->isRejected() ? 'Save and resubmit for review' : 'Save changes' }}
                </button>
            </form>
        </div>
    </div>
</x-layouts.panel>
