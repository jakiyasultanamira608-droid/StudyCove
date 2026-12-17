<x-layouts.app title="Courses">
    <section class="container py-4 py-lg-5">
        <div class="text-center mb-5">
            <h1 class="display-title mb-3" style="font-size: clamp(2.25rem, 5vw, 3.5rem);">Find your next <em>course</em></h1>
            <p class="lead-muted mx-auto mb-0" style="max-width: 36rem;">Every course here was reviewed and approved before it went live.</p>
        </div>

        <form method="GET" action="{{ route('courses.index') }}" class="card border-0 mb-4" role="search">
            <div class="card-body p-3">
                <div class="row g-2 align-items-center">
                    <div class="col-lg-6">
                        <label for="q" class="visually-hidden">Search courses</label>
                        <div class="position-relative">
                            <i class="bi bi-search position-absolute top-50 translate-middle-y text-body-secondary" style="left: 1rem;"></i>
                            <input type="search" id="q" name="q" value="{{ $search }}" class="form-control" style="padding-left: 2.6rem;"
                                   placeholder="Search by title, topic or instructor">
                        </div>
                    </div>
                    <div class="col-sm-6 col-lg-3">
                        <label for="category" class="visually-hidden">Category</label>
                        <select id="category" name="category" class="form-select" onchange="this.form.submit()">
                            <option value="">All categories</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected($categoryId === $category->id)>{{ $category->name }} ({{ $category->courses_count }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-sm-6 col-lg-3">
                        <label for="sort" class="visually-hidden">Sort by</label>
                        <select id="sort" name="sort" class="form-select" onchange="this.form.submit()">
                            @foreach (\App\Http\Controllers\CatalogueController::SORTS as $value => $label)
                                <option value="{{ $value }}" @selected($sort === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <noscript><button type="submit" class="btn btn-dark btn-sm mt-2">Apply</button></noscript>
            </div>
        </form>

        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <p class="text-body-secondary small mb-0">
                {{ $courses->total() }} {{ Str::plural('course', $courses->total()) }}
                @if ($search !== '') for “{{ $search }}” @endif
            </p>
            @if ($search !== '' || $categoryId !== null || $sort !== 'newest')
                <a href="{{ route('courses.index') }}" class="small text-link-arrow">Clear filters</a>
            @endif
        </div>

        @if ($courses->isEmpty())
            <div class="card border-0 surface-sand">
                <div class="card-body p-5 text-center">
                    <i class="bi bi-search fs-1 d-block mb-2 text-body-secondary"></i>
                    <h2 class="h5 fw-semibold">No courses found</h2>
                    <p class="text-body-secondary mb-0">Try another word or category.</p>
                </div>
            </div>
        @else
            <div class="row g-4">
                @foreach ($courses as $course)
                    <div class="col-sm-6 col-lg-4">
                        <x-course-card :course="$course" />
                    </div>
                @endforeach
            </div>

            <div class="mt-4 d-flex justify-content-center">{{ $courses->links() }}</div>
        @endif
    </section>
</x-layouts.app>
