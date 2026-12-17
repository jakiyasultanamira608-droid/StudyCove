<x-layouts.panel title="Instructor applications">
    <ul class="nav pill-tabs mb-4" style="margin-left: 0;">
        <li class="nav-item">
            <a href="{{ route('admin.applications.index') }}" @class(['nav-link', 'active' => ! $showArchive])>
                Waiting for approval <span class="opacity-75">({{ $pendingCount }})</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="{{ route('admin.applications.index', ['view' => 'rejected']) }}" @class(['nav-link', 'active' => $showArchive])>
                Rejected archive <span class="opacity-75">({{ $rejectedCount }})</span>
            </a>
        </li>
    </ul>

    <div class="card border-0">
        <div class="card-body p-0">
            @php($rows = $showArchive ? $rejectedApplications : $applications)

            @if ($rows->isEmpty())
                <div class="text-center text-body-secondary p-5">
                    <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                    {{ $showArchive ? 'No rejected applications.' : 'No applications are waiting for approval.' }}
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-soft">
                        <thead>
                            <tr>
                                <th class="ps-4">Applicant</th>
                                <th>Qualification</th>
                                <th>{{ $showArchive ? 'Rejected' : 'Applied' }}</th>
                                <th class="pe-4"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @if ($showArchive)
                                @foreach ($rejectedApplications as $rejected)
                                    <tr>
                                        <td class="ps-4">
                                            <div class="fw-semibold">{{ $rejected->full_name }}</div>
                                            <div class="small text-body-secondary">{{ $rejected->email }}</div>
                                        </td>
                                        <td class="small">{{ $rejected->qualification }}<div class="text-body-secondary">{{ $rejected->institution }}</div></td>
                                        <td class="small">
                                            {{ $rejected->rejected_at?->format('j M Y') }}
                                            <div class="text-body-secondary">by {{ $rejected->rejecter?->full_name ?? 'deleted user' }}</div>
                                        </td>
                                        <td class="text-end pe-4">
                                            <a href="{{ route('admin.applications.rejected.show', $rejected) }}" class="btn btn-light btn-sm">View</a>
                                        </td>
                                    </tr>
                                @endforeach
                            @else
                                @foreach ($applications as $application)
                                    <tr>
                                        <td class="ps-4">
                                            <div class="d-flex align-items-center gap-2">
                                                <x-avatar :user="$application->user" />
                                                <div>
                                                    <div class="fw-semibold">{{ $application->user->full_name }}</div>
                                                    <div class="small text-body-secondary">{{ $application->user->email }}</div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="small">{{ $application->qualification }}<div class="text-body-secondary">{{ $application->institution }}</div></td>
                                        <td class="small text-body-secondary">{{ $application->created_at->format('j M Y') }}</td>
                                        <td class="text-end pe-4">
                                            <a href="{{ route('admin.applications.show', $application) }}" class="btn btn-dark btn-sm">Review</a>
                                        </td>
                                    </tr>
                                @endforeach
                            @endif
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <div class="mt-4">{{ $rows->links() }}</div>
</x-layouts.panel>
