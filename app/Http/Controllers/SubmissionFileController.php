<?php

namespace App\Http\Controllers;

use App\Models\Submission;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Submitted files are private: only the student who sent one and the course's instructor can download it.
 */
class SubmissionFileController extends Controller
{
    public function __invoke(Submission $submission): StreamedResponse
    {
        Gate::authorize('download', $submission);

        abort_unless(Storage::disk('local')->exists($submission->file_path), 404);

        return Storage::disk('local')->download($submission->file_path, $submission->fileName());
    }
}
