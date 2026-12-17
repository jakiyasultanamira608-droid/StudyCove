<?php

namespace App\Http\Controllers;

use App\Models\Lesson;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Serves a lesson's private attachment only to people allowed to see it (FR-09).
 */
class LessonAttachmentController extends Controller
{
    public function __invoke(Lesson $lesson): StreamedResponse
    {
        Gate::authorize('downloadAttachment', $lesson);

        abort_if($lesson->attachment === null || ! Storage::disk('local')->exists($lesson->attachment), 404);

        // Inline, so PDFs and videos open in the browser; other types download.
        return Storage::disk('local')->response($lesson->attachment, $lesson->attachmentName());
    }
}
