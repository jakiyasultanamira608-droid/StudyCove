<x-layouts.panel title="New course">
    <a href="{{ route('instructor.courses.index') }}" class="text-link-arrow small d-inline-block mb-3">
        <i class="bi bi-arrow-left"></i> My courses
    </a>

    <div class="card border-0">
        <div class="card-body p-4 p-lg-5">
            <form method="POST" action="{{ route('instructor.courses.store') }}" enctype="multipart/form-data" novalidate>
                @csrf

                @include('instructor.courses._form')

                <div class="d-flex flex-wrap align-items-center gap-3">
                    <button type="submit" class="btn btn-primary">Create course</button>
                    <span class="small text-body-secondary">The course is sent for review. You can add lessons straight away.</span>
                </div>
            </form>
        </div>
    </div>
</x-layouts.panel>
