<x-layouts.panel title="Review application" :heading="$application->user->full_name">
    @error('application')
        <div class="alert alert-danger">{{ $message }}</div>
    @enderror

    <a href="{{ route('admin.applications.index') }}" class="text-link-arrow small d-inline-block mb-3">
        <i class="bi bi-arrow-left"></i> All applications
    </a>

    <div class="row g-4">
        <div class="col-xl-8">
            <div class="card border-0">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center gap-3 mb-4">
                        <x-avatar :user="$application->user" size="lg" />
                        <div>
                            <div class="h5 fw-semibold mb-0">{{ $application->user->full_name }}</div>
                            <span class="badge rounded-pill text-bg-warning">Pending approval</span>
                        </div>
                    </div>

                    <dl class="detail-list row mb-0">
                        <div class="col-md-6"><dt>Email</dt><dd>{{ $application->user->email }}</dd></div>
                        <div class="col-md-6"><dt>Phone</dt><dd>{{ $application->user->phone }}</dd></div>
                        <div class="col-md-6"><dt>Highest qualification</dt><dd>{{ $application->qualification }}</dd></div>
                        <div class="col-md-6"><dt>Institution</dt><dd>{{ $application->institution }}</dd></div>
                        <div class="col-md-6"><dt>Skills</dt><dd>{{ $application->skills }}</dd></div>
                        <div class="col-md-6"><dt>Years of experience</dt><dd>{{ $application->years_experience }}</dd></div>
                        <div class="col-12"><dt>Bio</dt><dd>{{ $application->user->bio }}</dd></div>
                        <div class="col-12"><dt>Applied</dt><dd class="mb-0">{{ $application->created_at->format('j F Y, g:i A') }}</dd></div>
                    </dl>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="card border-0 mb-4">
                <div class="card-body p-4">
                    <h2 class="h6 fw-semibold mb-3">CV / resume</h2>
                    @if ($application->cv_file)
                        <a href="{{ route('admin.applications.cv', $application) }}" class="btn btn-light w-100">
                            <i class="bi bi-download me-1"></i> Download CV
                        </a>
                    @else
                        <p class="text-body-secondary small mb-0">No CV was uploaded.</p>
                    @endif
                </div>
            </div>

            <div class="card border-0 surface-sand">
                <div class="card-body p-4">
                    <h2 class="h6 fw-semibold mb-3">Decision</h2>
                    <form method="POST" action="{{ route('admin.applications.approve', $application) }}" class="mb-2">
                        @csrf
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-check-lg me-1"></i> Approve instructor
                        </button>
                    </form>
                    <form method="POST" action="{{ route('admin.applications.reject', $application) }}"
                          onsubmit="return confirm('Reject this application? It will be moved to the archive and the applicant will be emailed.');">
                        @csrf
                        <button type="submit" class="btn btn-outline-secondary w-100">Reject</button>
                    </form>
                    <p class="small text-body-secondary mt-3 mb-0">
                        Approving emails the instructor a link to choose their own password.
                    </p>
                </div>
            </div>
        </div>
    </div>
</x-layouts.panel>
