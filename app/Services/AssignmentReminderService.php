<?php

namespace App\Services;

use App\Mail\AssignmentReminderMail;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Reminder;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Deadline reminders (FR-16): one e-mail and one notification per student per assignment.
 */
class AssignmentReminderService
{
    /** Remind students about assignments due within this many hours. */
    public const HOURS_BEFORE_DUE = 24;

    /**
     * Remind every student with an Active enrollment who has not submitted and has not been reminded yet.
     *
     * @return int How many reminders were sent.
     */
    public function sendDueSoon(): int
    {
        $assignments = Assignment::with('lesson.course')
            ->where('due_date', '>', now())
            ->where('due_date', '<=', now()->addHours(self::HOURS_BEFORE_DUE))
            ->whereHas('lesson.course', fn (Builder $course) => $course->where('status', Course::STATUS_APPROVED))
            ->get();

        $sent = 0;

        foreach ($assignments as $assignment) {
            foreach ($this->studentsToRemind($assignment) as $student) {
                if ($this->remind($assignment, $student)) {
                    $sent++;
                }
            }
        }

        return $sent;
    }

    /**
     * @return Collection<int, User>
     */
    private function studentsToRemind(Assignment $assignment): Collection
    {
        return User::whereHas('enrollments', fn (Builder $enrollment) => $enrollment
            ->where('course_id', $assignment->lesson->course_id)
            ->where('status', Enrollment::STATUS_ACTIVE))
            ->whereDoesntHave('submissions', fn (Builder $submission) => $submission->where('assignment_id', $assignment->id))
            ->whereDoesntHave('reminders', fn (Builder $reminder) => $reminder->where('assignment_id', $assignment->id))
            ->get();
    }

    /**
     * Record the reminder first, so a student is never reminded twice even if two checks run at once.
     * The e-mail is queued, so a mail failure cannot undo the reminder.
     */
    private function remind(Assignment $assignment, User $student): bool
    {
        $course = $assignment->lesson->course;
        $lessonRoute = ['courses.lessons.show', [$course, $assignment->lesson]];

        try {
            DB::transaction(function () use ($assignment, $student, $course, $lessonRoute): void {
                Reminder::create(['assignment_id' => $assignment->id, 'user_id' => $student->id, 'sent_at' => now()]);

                UserNotification::create([
                    'user_id' => $student->id,
                    'message' => '"'.$assignment->title.'" in "'.$course->title.'" is due '.$assignment->formattedDueDate().'. You have not submitted it yet.',
                    'link' => route(...$lessonRoute, absolute: false),
                    'is_read' => false,
                ]);
            });
        } catch (UniqueConstraintViolationException) {
            return false;
        }

        Mail::to($student->email)->queue(new AssignmentReminderMail(
            $student->full_name,
            $assignment->title,
            $course->title,
            $assignment->formattedDueDate(),
            route(...$lessonRoute),
        ));

        return true;
    }
}
