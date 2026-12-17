<x-layouts.panel title="Rejected application" :heading="$application->full_name">
    <a href="{{ route('admin.applications.index', ['view' => 'rejected']) }}" class="text-link-arrow small d-inline-block mb-3">
        <i class="bi bi-arrow-left"></i> Rejected archive
    </a>

    <div class="row g-4">
        <div class="col-xl-8">
            <div class="card border-0">
                <div class="card-body p-4">
                    <span class="badge rounded-pill text-bg-secondary mb-4">Rejected</span>

                    <dl class="detail-list row mb-0">
                        <div class="col-md-6"><dt>Email</dt><dd>{{ $application->email }}</dd></div>
                        <div class="col-md-6"><dt>Phone</dt><dd>{{ $application->phone ?? '—' }}</dd></div>
                        <div class="col-md-6"><dt>Highest qualification</dt><dd>{{ $application->qualification }}</dd></div>
                        <div class="col-md-6"><dt>Institution</dt><dd>{{ $application->institution }}</dd></div>
                        <div class="col-md-6"><dt>Skills</dt><dd>{{ $application->skills }}</dd></div>
                        <div class="col-md-6"><dt>Years of experience</dt><dd>{{ $application->years_experience }}</dd></div>
                        <div class="col-12"><dt>Bio</dt><dd>{{ $application->bio ?? '—' }}</dd></div>
                        <div class="col-md-6"><dt>Applied</dt><dd>{{ $application->applied_at?->format('j F Y, g:i A') ?? '—' }}</dd></div>
                        <div class="col-md-6">
                            <dt>Rejected</dt>
                            <dd class="mb-0">
                                {{ $application->rejected_at?->format('j F Y, g:i A') }}
                                by {{ $application->rejecter?->full_name ?? 'deleted user' }}
                            </dd>
                        </div>
                    </dl>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="card border-0">
                <div class="card-body p-4">
                    <h2 class="h6 fw-semibold mb-3">CV / resume</h2>
                    @if ($application->cv_file)
                        <a href="{{ route('admin.applications.rejected.cv', $application) }}" class="btn btn-light w-100">
                            <i class="bi bi-download me-1"></i> Download CV
                        </a>
                    @else
                        <p class="text-body-secondary small mb-0">No CV was uploaded.</p>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-layouts.panel>
