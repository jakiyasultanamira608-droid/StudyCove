<?php

namespace App\Services;

use App\Mail\ApplicationRejectedMail;
use App\Mail\InstructorApprovedMail;
use App\Models\InstructorProfile;
use App\Models\RejectedApplication;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

/**
 * The administrator's decision on a submitted instructor application (FR-05, steps 6-7).
 */
class InstructorApplicationReviewService
{
    /**
     * Approve the profile and email the instructor a link to choose their own password.
     */
    public function approve(InstructorProfile $profile): void
    {
        $this->ensurePending($profile);

        $profile->update([
            'status' => InstructorProfile::STATUS_APPROVED,
            'approved_at' => now(),
        ]);

        $instructor = $profile->user;
        $token = Password::broker()->createToken($instructor);

        UserNotification::create([
            'user_id' => $instructor->id,
            'message' => 'Welcome to StudyCove! Your instructor application was approved. You can now create your first course.',
            'link' => route('instructor.courses.create', absolute: false),
            'is_read' => false,
        ]);

        Mail::to($instructor->email)->queue(new InstructorApprovedMail(
            $instructor->full_name,
            route('password.reset', ['token' => $token, 'email' => $instructor->email]),
            (int) config('auth.passwords.'.config('auth.defaults.passwords').'.expire'),
        ));
    }

    /**
     * Move the application to the archive, remove the account and tell the applicant.
     */
    public function reject(InstructorProfile $profile, User $admin): RejectedApplication
    {
        $this->ensurePending($profile);

        $applicant = $profile->user;

        $archived = DB::transaction(function () use ($profile, $applicant, $admin): RejectedApplication {
            $archived = RejectedApplication::create([
                'full_name' => $applicant->full_name,
                'email' => $applicant->email,
                'phone' => $applicant->phone,
                'qualification' => $profile->qualification,
                'institution' => $profile->institution,
                'skills' => $profile->skills,
                'years_experience' => $profile->years_experience,
                'bio' => $applicant->bio,
                'cv_file' => $profile->cv_file,
                'applied_at' => $profile->created_at,
                'rejected_at' => now(),
                'rejected_by' => $admin->id,
            ]);

            // The profile is removed with the user (cascade). The CV file stays with the archive.
            $applicant->delete();

            return $archived;
        });

        Mail::to($archived->email)->queue(new ApplicationRejectedMail($archived->full_name));

        return $archived;
    }

    /**
     * @throws ValidationException
     */
    private function ensurePending(InstructorProfile $profile): void
    {
        if (! $profile->isPending()) {
            throw ValidationException::withMessages([
                'application' => 'This application has already been decided.',
            ]);
        }
    }
}
