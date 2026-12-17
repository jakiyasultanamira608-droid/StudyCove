<x-layouts.panel title="Requests to teach">
    @error('request')
        <div class="alert alert-danger">{{ $message }}</div>
    @enderror

    <ul class="nav pill-tabs mb-4" style="margin-left: 0;">
        @foreach (['pending' => 'Pending', 'approved' => 'Approved', 'denied' => 'Denied'] as $value => $label)
            <li class="nav-item">
                <a href="{{ route('admin.access-requests.index', ['status' => $value]) }}"
                   @class(['nav-link', 'active' => $status === $value])>
                    {{ $label }} <span class="opacity-75">({{ $counts[$value] ?? 0 }})</span>
                </a>
            </li>
        @endforeach
    </ul>

    <div class="card border-0">
        <div class="card-body p-0">
            @if ($accessRequests->isEmpty())
                <div class="text-center text-body-secondary p-5">
                    <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                    No {{ $status }} requests.
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-soft">
                        <thead>
                            <tr>
                                <th class="ps-4">Email</th>
                                <th>Requested</th>
                                @if ($status === 'pending')
                                    <th class="text-end pe-4">Decision</th>
                                @else
                                    <th>Decided by</th>
                                    @if ($status === 'approved')
                                        <th class="pe-4">Invitation</th>
                                    @endif
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($accessRequests as $accessRequest)
                                <tr>
                                    <td class="ps-4 fw-semibold">{{ $accessRequest->email }}</td>
                                    <td class="text-body-secondary small">{{ $accessRequest->created_at->format('j M Y, g:i A') }}</td>
                                    @if ($status === 'pending')
                                        <td class="text-end pe-4">
                                            <div class="d-inline-flex gap-2">
                                                <form method="POST" action="{{ route('admin.access-requests.approve', $accessRequest) }}">
                                                    @csrf
                                                    <button type="submit" class="btn btn-primary btn-sm">
                                                        <i class="bi bi-check-lg"></i> Approve
                                                    </button>
                                                </form>
                                                <form method="POST" action="{{ route('admin.access-requests.deny', $accessRequest) }}"
                                                      onsubmit="return confirm({{ Js::from('Deny the request from '.$accessRequest->email.'?') }});">
                                                    @csrf
                                                    <button type="submit" class="btn btn-outline-secondary btn-sm">Deny</button>
                                                </form>
                                            </div>
                                        </td>
                                    @else
                                        <td class="small">
                                            {{ $accessRequest->decider?->full_name ?? 'Deleted user' }}
                                            <div class="text-body-secondary">{{ $accessRequest->decided_at?->format('j M Y, g:i A') }}</div>
                                        </td>
                                        @if ($status === 'approved')
                                            <td class="pe-4 small">
                                                @if ($accessRequest->is_used)
                                                    <span class="badge rounded-pill text-bg-success">Application sent</span>
                                                @elseif ($accessRequest->attempts >= \App\Models\InstructorAccessRequest::MAX_ATTEMPTS)
                                                    <span class="badge rounded-pill text-bg-danger">Locked</span>
                                                @elseif ($accessRequest->isExpired())
                                                    <span class="badge rounded-pill text-bg-secondary">Expired</span>
                                                @else
                                                    <span class="badge rounded-pill text-bg-warning">Waiting for applicant</span>
                                                @endif
                                            </td>
                                        @endif
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <div class="mt-4">{{ $accessRequests->links() }}</div>
</x-layouts.panel>
