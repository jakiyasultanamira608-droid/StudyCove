<?php

namespace App\Policies;

use App\Models\Submission;
use App\Models\User;

class SubmissionPolicy
{
    /**
     * A submitted file can be downloaded only by the student who sent it and the course's instructors (FR-14).
     */
    public function download(User $user, Submission $submission): bool
    {
        return $submission->user_id === $user->id || $this->teachesCourseOf($user, $submission);
    }

    /**
     * Only the course's instructors grade its submissions (FR-15).
     */
    public function grade(User $user, Submission $submission): bool
    {
        return $this->teachesCourseOf($user, $submission);
    }

    private function teachesCourseOf(User $user, Submission $submission): bool
    {
        return $submission->assignment->lesson->course->isTaughtBy($user);
    }
}
