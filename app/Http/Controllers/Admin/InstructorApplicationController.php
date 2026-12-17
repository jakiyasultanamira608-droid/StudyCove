<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InstructorProfile;
use App\Models\RejectedApplication;
use App\Services\InstructorApplicationReviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Review submitted instructor applications and the rejected archive (FR-05, steps 6-7).
 */
class InstructorApplicationController extends Controller
{
    public function __construct(private InstructorApplicationReviewService $reviews) {}

    public function index(Request $request): View
    {
        $showArchive = $request->query('view') === 'rejected';

        return view('admin.applications.index', [
            'showArchive' => $showArchive,
            'applications' => $showArchive
                ? null
                : InstructorProfile::with('user')->where('status', InstructorProfile::STATUS_PENDING)->oldest()->paginate(15),
            'rejectedApplications' => $showArchive
                ? RejectedApplication::with('rejecter')->latest('rejected_at')->paginate(15)->withQueryString()
                : null,
            'pendingCount' => InstructorProfile::where('status', InstructorProfile::STATUS_PENDING)->count(),
            'rejectedCount' => RejectedApplication::count(),
        ]);
    }

    public function show(InstructorProfile $application): View
    {
        $application->load('user');

        return view('admin.applications.show', [
            'application' => $application,
        ]);
    }

    public function showRejected(RejectedApplication $rejectedApplication): View
    {
        $rejectedApplication->load('rejecter');

        return view('admin.applications.rejected', [
            'application' => $rejectedApplication,
        ]);
    }

    public function cv(InstructorProfile $application): StreamedResponse
    {
        return $this->downloadCv($application->cv_file, $application->user->full_name);
    }

    public function rejectedCv(RejectedApplication $rejectedApplication): StreamedResponse
    {
        return $this->downloadCv($rejectedApplication->cv_file, $rejectedApplication->full_name);
    }

    public function approve(InstructorProfile $application): RedirectResponse
    {
        $this->reviews->approve($application);

        return redirect()->route('admin.applications.index')
            ->with('success', $application->user->full_name.' is now an instructor. We have emailed them a link to choose their password.');
    }

    public function reject(Request $request, InstructorProfile $application): RedirectResponse
    {
        $archived = $this->reviews->reject($application, $request->user());

        return redirect()->route('admin.applications.index')
            ->with('success', 'The application from '.$archived->full_name.' was rejected and moved to the archive.');
    }

    private function downloadCv(?string $path, string $ownerName): StreamedResponse
    {
        abort_if($path === null || ! Storage::disk('local')->exists($path), 404, 'The CV file could not be found.');

        $fileName = 'CV - '.Str::slug($ownerName).'.'.pathinfo($path, PATHINFO_EXTENSION);

        return Storage::disk('local')->download($path, $fileName);
    }
}
