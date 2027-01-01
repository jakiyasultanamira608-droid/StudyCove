<?php

namespace App\Services;

use App\Models\Course;
use App\Models\InstructorProfile;
use App\Models\User;
use App\Models\UserNotification;
use App\UserRole;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The admin decides which instructors teach a course. Everyone on the team has the same access.
 */
class CourseTeamService
{
    /**
     * Approved, active instructors who are not yet on the course's team.
     *
     * @return Collection<int, User>
     */
    public function availableInstructors(Course $course): Collection
    {
        return $this->approvedInstructors()
            ->whereDoesntHave('courses', fn (Builder $courses) => $courses->whereKey($course->id))
            ->orderBy('full_name')
            ->get();
    }

    /**
     * @throws ValidationException
     */
    public function assign(Course $course, int $instructorId): User
    {
        $instructor = $this->approvedInstructors()->find($instructorId)
            ?? $this->fail('Choose an approved, active instructor.');

        if ($course->isTaughtBy($instructor)) {
            $this->fail($instructor->full_name.' already teaches this course.');
        }

        $course->instructors()->attach($instructor->id);

        UserNotification::create([
            'user_id' => $instructor->id,
            'message' => 'You were added to the teaching team of "'.$course->title.'".',
            'link' => route('instructor.courses.show', $course, absolute: false),
            'is_read' => false,
        ]);

        return $instructor;
    }

    /**
     * @throws ValidationException
     */
    public function remove(Course $course, User $instructor): void
    {
        DB::transaction(function () use ($course, $instructor): void {
            // Locking the course row stops two removals at once from leaving it with no instructor.
            Course::whereKey($course->id)->lockForUpdate()->first();

            if (! $course->instructors()->whereKey($instructor->id)->exists()) {
                $this->fail($instructor->full_name.' does not teach this course.');
            }

            if ($course->instructors()->count() <= 1) {
                $this->fail('A course needs at least one instructor. Add another instructor before removing '.$instructor->full_name.'.');
            }

            $course->instructors()->detach($instructor->id);
        });

        UserNotification::create([
            'user_id' => $instructor->id,
            'message' => 'You were removed from the teaching team of "'.$course->title.'".',
            'link' => route('instructor.courses.index', absolute: false),
            'is_read' => false,
        ]);
    }

    /**
     * @return Builder<User>
     */
    private function approvedInstructors(): Builder
    {
        return User::query()
            ->where('role', UserRole::Instructor)
            ->where('is_active', true)
            ->whereHas('instructorProfile', fn (Builder $profile) => $profile->where('status', InstructorProfile::STATUS_APPROVED));
    }

    /**
     * @throws ValidationException
     */
    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['team' => $message])->errorBag('team');
    }
}
