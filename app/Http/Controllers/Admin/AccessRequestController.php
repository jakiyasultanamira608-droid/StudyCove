<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InstructorAccessRequest;
use App\Services\InstructorInvitationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Review requests to teach (FR-05, step 2).
 */
class AccessRequestController extends Controller
{
    private const STATUSES = [
        InstructorAccessRequest::STATUS_PENDING,
        InstructorAccessRequest::STATUS_APPROVED,
        InstructorAccessRequest::STATUS_DENIED,
    ];

    public function __construct(private InstructorInvitationService $invitations) {}

    public function index(Request $request): View
    {
        $status = in_array($request->query('status'), self::STATUSES, true)
            ? $request->query('status')
            : InstructorAccessRequest::STATUS_PENDING;

        $accessRequests = InstructorAccessRequest::with('decider')
            ->where('status', $status)
            ->orderBy($status === InstructorAccessRequest::STATUS_PENDING ? 'created_at' : 'decided_at', $status === InstructorAccessRequest::STATUS_PENDING ? 'asc' : 'desc')
            ->paginate(15)
            ->withQueryString();

        $counts = InstructorAccessRequest::selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('admin.access-requests.index', [
            'accessRequests' => $accessRequests,
            'status' => $status,
            'counts' => $counts,
        ]);
    }

    public function approve(Request $request, InstructorAccessRequest $accessRequest): RedirectResponse
    {
        $this->invitations->approve($accessRequest, $request->user());

        return back()->with('success', 'Request approved. An invitation link and code have been emailed to '.$accessRequest->email.'.');
    }

    public function deny(Request $request, InstructorAccessRequest $accessRequest): RedirectResponse
    {
        $this->invitations->deny($accessRequest, $request->user());

        return back()->with('success', 'Request from '.$accessRequest->email.' has been denied.');
    }
}
