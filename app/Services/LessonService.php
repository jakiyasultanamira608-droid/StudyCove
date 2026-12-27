<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Lesson;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Lesson management inside an instructor's course (FR-09).
 */
class LessonService
{
    /**
     * Add a lesson at the end of the course.
     *
     * @param  array{title: string, content: string, video_url?: string|null}  $details
     */
    public function create(Course $course, array $details, ?UploadedFile $attachment): Lesson
    {
        return DB::transaction(function () use ($course, $details, $attachment): Lesson {
            $lastPosition = (int) $course->lessons()->lockForUpdate()->max('display_order');

            return $course->lessons()->create([
                ...$details,
                'attachment' => $attachment ? $this->storeAttachment($attachment) : null,
                'display_order' => $lastPosition + 1,
            ]);
        });
    }

    /**
     * @param  array{title: string, content: string, video_url?: string|null}  $details
     */
    public function update(Lesson $lesson, array $details, ?UploadedFile $attachment, bool $removeAttachment): void
    {
        $oldAttachment = $lesson->attachment;
        $lesson->fill($details);

        if ($attachment !== null) {
            $lesson->attachment = $this->storeAttachment($attachment);
        } elseif ($removeAttachment) {
            $lesson->attachment = null;
        }

        $lesson->save();

        if ($oldAttachment !== null && $oldAttachment !== $lesson->attachment) {
            $this->deleteAttachment($oldAttachment);
        }
    }

    /**
     * Delete the lesson (and its assignments) and close the gap in the order.
     */
    public function delete(Lesson $lesson): void
    {
        $attachment = $lesson->attachment;
        $submissionFiles = AssignmentService::submissionFilesOf($lesson);

        DB::transaction(function () use ($lesson): void {
            $lesson->delete();

            Lesson::where('course_id', $lesson->course_id)
                ->where('display_order', '>', $lesson->display_order)
                ->decrement('display_order');
        });

        if ($attachment !== null) {
            $this->deleteAttachment($attachment);
        }

        AssignmentService::deleteSubmissionFiles($submissionFiles);
    }

    /**
     * Swap the lesson with the one above or below it.
     */
    public function move(Lesson $lesson, string $direction): void
    {
        DB::transaction(function () use ($lesson, $direction): void {
            $neighbour = Lesson::where('course_id', $lesson->course_id)
                ->where('display_order', $direction === 'up' ? '<' : '>', $lesson->display_order)
                ->orderBy('display_order', $direction === 'up' ? 'desc' : 'asc')
                ->lockForUpdate()
                ->first();

            if ($neighbour === null) {
                return;
            }

            [$lesson->display_order, $neighbour->display_order] = [$neighbour->display_order, $lesson->display_order];
            $lesson->save();
            $neighbour->save();
        });
    }

    /**
     * Keep the original file name (made safe) inside its own folder, on the private disk.
     */
    private function storeAttachment(UploadedFile $file): string
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $baseName = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'lesson-file';

        return $file->storeAs(Lesson::ATTACHMENT_DIRECTORY.'/'.Str::uuid(), $baseName.'.'.$extension, 'local');
    }

    private function deleteAttachment(string $path): void
    {
        Storage::disk('local')->deleteDirectory(dirname($path));
    }
}
