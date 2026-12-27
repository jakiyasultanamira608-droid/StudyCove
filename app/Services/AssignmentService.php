<?php

namespace App\Services;

use App\Models\Assignment;
use App\Models\Lesson;
use App\Models\Submission;
use Illuminate\Support\Facades\Storage;

/**
 * Creating, editing and deleting assignments on a course's lessons (FR-14).
 */
class AssignmentService
{
    /**
     * @param  array{lesson_id: int|string, title: string, description: string, due_date: string}  $data
     */
    public function create(array $data): Assignment
    {
        return Assignment::create($data);
    }

    /**
     * @param  array{lesson_id: int|string, title: string, description: string, due_date: string}  $data
     */
    public function update(Assignment $assignment, array $data): Assignment
    {
        $assignment->update($data);

        return $assignment;
    }

    /**
     * Delete the assignment, its submissions and reminders (by cascade) and the submitted files.
     */
    public function delete(Assignment $assignment): void
    {
        $files = $assignment->submissions()->pluck('file_path');

        $assignment->delete();

        self::deleteSubmissionFiles($files->all());
    }

    /**
     * Remove the stored files of submissions that were deleted, for example with their lesson.
     *
     * @param  array<int, string>  $paths
     */
    public static function deleteSubmissionFiles(array $paths): void
    {
        foreach ($paths as $path) {
            Storage::disk('local')->deleteDirectory(dirname($path));
        }
    }

    /**
     * Paths of every submitted file on a lesson, collected before the lesson is deleted.
     *
     * @return array<int, string>
     */
    public static function submissionFilesOf(Lesson $lesson): array
    {
        return Submission::whereIn('assignment_id', $lesson->assignments()->select('id'))
            ->pluck('file_path')
            ->all();
    }
}
