<x-layouts.panel title="Admin dashboard" heading="Overview">
    <x-stat-cards :stats="$stats" />

    <h2 class="h5 fw-semibold mt-5 mb-3">Needs your attention</h2>
    <div class="row g-3">
        <div class="col-md-6">
            <a href="{{ route('admin.access-requests.index') }}" class="card border-0 surface-sand h-100 text-decoration-none text-body">
                <div class="card-body p-4 d-flex align-items-center justify-content-between gap-3">
                    <div>
                        <div class="fw-semibold">Requests to teach</div>
                        <div class="small text-body-secondary">Approve or deny new instructor requests</div>
                    </div>
                    <span class="font-serif fs-2 fw-semibold">{{ $pendingAccessRequests }}</span>
                </div>
            </a>
        </div>
        <div class="col-md-6">
            <a href="{{ route('admin.applications.index') }}" class="card border-0 surface-sky h-100 text-decoration-none text-body">
                <div class="card-body p-4 d-flex align-items-center justify-content-between gap-3">
                    <div>
                        <div class="fw-semibold">Instructor applications</div>
                        <div class="small text-body-secondary">Review CVs and approve instructors</div>
                    </div>
                    <span class="font-serif fs-2 fw-semibold">{{ $pendingApplications }}</span>
                </div>
            </a>
        </div>
        <div class="col-md-6">
            <a href="{{ route('admin.courses.index') }}" class="card border-0 surface-white h-100 text-decoration-none text-body">
                <div class="card-body p-4 d-flex align-items-center justify-content-between gap-3">
                    <div>
                        <div class="fw-semibold">Courses to review</div>
                        <div class="small text-body-secondary">Preview new courses and approve or reject them</div>
                    </div>
                    <span class="font-serif fs-2 fw-semibold">{{ $pendingCourses }}</span>
                </div>
            </a>
        </div>
    </div>
</x-layouts.panel>
