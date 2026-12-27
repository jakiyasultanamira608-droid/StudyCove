<?php

namespace App\Services;

use App\Models\Assignment;
use App\Models\Submission;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Handing in assignment files (FR-14) and grading them (FR-15).
 */
class SubmissionService
{
    /**
     * One file per student per assignment. It can be replaced until the due date, unless it is already graded.
     *
     * @throws ValidationException
     */
    public function submit(User $student, Assignment $assignment, UploadedFile $file): Submission
    {
        if (! $assignment->isOpen()) {
            $this->fail($assignment, 'The due date has passed, so this assignment no longer accepts submissions.');
        }

        $existing = $this->submissionOf($student, $assignment);

        if ($existing?->isGraded()) {
            $this->fail($assignment, 'This assignment has already been graded, so the file can no longer be replaced.');
        }

        $path = $this->storeFile($file);
        $previousPath = $existing?->file_path;

        try {
            $submission = $this->save($student, $assignment, $path);
        } catch (\Throwable $exception) {
            AssignmentService::deleteSubmissionFiles([$path]);

            throw $exception;
        }

        if ($previousPath !== null && $previousPath !== $path) {
            AssignmentService::deleteSubmissionFiles([$previousPath]);
        }

        return $submission;
    }

    /**
     * Save a grade from 0 to 100 and optional feedback. Grading again updates the grade.
     */
    public function grade(Submission $submission, float $grade, ?string $feedback): Submission
    {
        $isRegrade = $submission->isGraded();
        $assignment = $submission->assignment;
        $lesson = $assignment->lesson;

        DB::transaction(function () use ($submission, $grade, $feedback, $isRegrade, $assignment, $lesson): void {
            $submission->update([
                'grade' => $grade,
                'feedback' => filled($feedback) ? $feedback : null,
                'graded_at' => now(),
            ]);

            UserNotification::create([
                'user_id' => $submission->user_id,
                'message' => ($isRegrade ? 'Your grade for "' : 'Your submission for "').$assignment->title.'" '
                    .($isRegrade ? 'was updated' : 'was graded').': '.$submission->formattedGrade().' / 100.',
                'link' => route('courses.lessons.show', [$lesson->course_id, $lesson->id], absolute: false),
                'is_read' => false,
            ]);
        });

        return $submission;
    }

    private function submissionOf(User $student, Assignment $assignment): ?Submission
    {
        return Submission::where('assignment_id', $assignment->id)->where('user_id', $student->id)->first();
    }

    private function save(User $student, Assignment $assignment, string $path): Submission
    {
        $values = ['file_path' => $path, 'submitted_at' => now()];

        try {
            return DB::transaction(fn (): Submission => Submission::updateOrCreate(
                ['assignment_id' => $assignment->id, 'user_id' => $student->id],
                $values,
            ));
        } catch (UniqueConstraintViolationException) {
            // Two uploads arrived at the same moment; the other one created the row, so update it.
            $submission = $this->submissionOf($student, $assignment);
            $submission->update($values);

            return $submission;
        }
    }

    /**
     * Keep the student's file name so the instructor can recognise it: submissions/{uuid}/my-report.pdf
     */
    private function storeFile(UploadedFile $file): string
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $baseName = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'submission';

        return $file->storeAs(Submission::FILE_DIRECTORY.'/'.Str::uuid(), $baseName.'.'.$extension, 'local');
    }

    /**
     * @throws ValidationException
     */
    private function fail(Assignment $assignment, string $message): never
    {
        throw ValidationException::withMessages(['file' => $message])->errorBag('submit'.$assignment->id);
    }
}
