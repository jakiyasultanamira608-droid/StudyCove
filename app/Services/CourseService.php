<?php

namespace App\Services;

use App\Models\Course;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Instructor course management (FR-07).
 */
class CourseService
{
    public const THUMBNAIL_DIRECTORY = 'course-thumbnails';

    /**
     * Create a course as Pending with a unique code such as SC001.
     *
     * @param  array{title: string, description: string, category_id: int|string, price: int|float|string}  $details
     */
    public function create(User $instructor, array $details, ?UploadedFile $thumbnail): Course
    {
        $thumbnailPath = $thumbnail?->store(self::THUMBNAIL_DIRECTORY, 'public');

        return DB::transaction(function () use ($instructor, $details, $thumbnailPath): Course {
            $course = Course::create([
                ...$details,
                // Temporary unique value; replaced below once the id is known.
                'course_code' => 'TMP-'.Str::uuid(),
                'instructor_id' => $instructor->id,
                'thumbnail' => $thumbnailPath,
                'status' => Course::STATUS_PENDING,
            ]);

            $course->update(['course_code' => 'SC'.str_pad((string) $course->id, 3, '0', STR_PAD_LEFT)]);
            $course->instructors()->attach($instructor->id);

            return $course;
        });
    }

    /**
     * Save changes. Saving a rejected course sends it back for review.
     *
     * @param  array{title: string, description: string, category_id: int|string, price: int|float|string}  $details
     * @return bool Whether the course was resubmitted for review.
     */
    public function update(Course $course, array $details, ?UploadedFile $thumbnail, bool $removeThumbnail): bool
    {
        $oldThumbnail = $course->thumbnail;
        $course->fill($details);

        if ($thumbnail !== null) {
            $course->thumbnail = $thumbnail->store(self::THUMBNAIL_DIRECTORY, 'public');
        } elseif ($removeThumbnail) {
            $course->thumbnail = null;
        }

        $resubmitted = $course->isRejected();

        if ($resubmitted) {
            $course->status = Course::STATUS_PENDING;
            $course->rejection_reason = null;
        }

        $course->save();

        if ($oldThumbnail !== null && $oldThumbnail !== $course->thumbnail) {
            Storage::disk('public')->delete($oldThumbnail);
        }

        return $resubmitted;
    }

    /**
     * Delete the course with its lessons and assignments. Courses with enrollments are kept.
     *
     * @throws ValidationException
     */
    public function delete(Course $course): void
    {
        if ($course->enrollments()->exists()) {
            throw ValidationException::withMessages([
                'course' => 'This course has enrolled students, so it cannot be deleted.',
            ]);
        }

        $attachments = $course->lessons()->whereNotNull('attachment')->pluck('attachment');
        $thumbnail = $course->thumbnail;

        // Lessons, assignments, submissions and reminders are removed by cascading foreign keys.
        $course->delete();

        foreach ($attachments as $attachment) {
            Storage::disk('local')->deleteDirectory(dirname($attachment));
        }

        if ($thumbnail !== null) {
            Storage::disk('public')->delete($thumbnail);
        }
    }
}
