<?php

namespace App\Services;

use App\Mail\AccessRequestDeniedMail;
use App\Mail\InstructorInvitationMail;
use App\Models\InstructorAccessRequest;
use App\Models\InstructorProfile;
use App\Models\User;
use App\UserRole;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Instructor onboarding up to the submitted application (FR-05, steps 1-5).
 */
class InstructorInvitationService
{
    public const CV_DIRECTORY = 'instructor-cvs';

    public function request(string $email): InstructorAccessRequest
    {
        return InstructorAccessRequest::create([
            'email' => Str::lower($email),
            // The invitation email holds both a link and a code. Verification records the one actually used.
            'method' => InstructorAccessRequest::METHOD_LINK,
            'status' => InstructorAccessRequest::STATUS_PENDING,
        ]);
    }

    /**
     * Approve the request and email a one-time link and a 6-digit code, valid for 24 hours.
     */
    public function approve(InstructorAccessRequest $accessRequest, User $admin): void
    {
        $this->ensurePending($accessRequest);

        $code = (string) random_int(100000, 999999);
        $token = Str::random(64);

        $accessRequest->update([
            'status' => InstructorAccessRequest::STATUS_APPROVED,
            'code_hash' => Hash::make($code),
            'access_token' => InstructorAccessRequest::hashToken($token),
            'expires_at' => now()->addHours(InstructorAccessRequest::INVITATION_LIFETIME_HOURS),
            'attempts' => 0,
            'decided_by' => $admin->id,
            'decided_at' => now(),
        ]);

        Mail::to($accessRequest->email)->queue(new InstructorInvitationMail(
            route('instructor.invitation.show', $token),
            $code,
            $accessRequest->expires_at,
        ));
    }

    public function deny(InstructorAccessRequest $accessRequest, User $admin): void
    {
        $this->ensurePending($accessRequest);

        $accessRequest->update([
            'status' => InstructorAccessRequest::STATUS_DENIED,
            'decided_by' => $admin->id,
            'decided_at' => now(),
        ]);

        Mail::to($accessRequest->email)->queue(new AccessRequestDeniedMail);
    }

    public function findByToken(string $token): ?InstructorAccessRequest
    {
        return InstructorAccessRequest::where('access_token', InstructorAccessRequest::hashToken($token))->first();
    }

    public function findOpenInvitationFor(string $email): ?InstructorAccessRequest
    {
        return InstructorAccessRequest::where('email', Str::lower($email))
            ->where('status', InstructorAccessRequest::STATUS_APPROVED)
            ->where('is_used', false)
            ->latest('id')
            ->first();
    }

    /**
     * Check the invitation code. At most five wrong codes are allowed.
     *
     * @throws ValidationException
     */
    public function verify(InstructorAccessRequest $accessRequest, string $code, string $method): void
    {
        Cache::lock('instructor-invitation:'.$accessRequest->id, 10)->block(5, function () use ($accessRequest, $code, $method): void {
            $accessRequest->refresh();

            if (! $accessRequest->isApproved() || $accessRequest->is_used) {
                $this->fail('This invitation has already been used or is no longer valid.');
            }

            if ($accessRequest->isExpired()) {
                $this->fail('This invitation has expired. Please send a new request to teach.');
            }

            if ($accessRequest->attempts >= InstructorAccessRequest::MAX_ATTEMPTS) {
                $this->fail('Too many wrong codes. This invitation is locked. Please send a new request to teach.');
            }

            if (! Hash::check($code, $accessRequest->code_hash)) {
                $accessRequest->increment('attempts');
                $attemptsLeft = InstructorAccessRequest::MAX_ATTEMPTS - $accessRequest->attempts;

                $this->fail($attemptsLeft > 0
                    ? "That code is not correct. You have {$attemptsLeft} attempts left."
                    : 'Too many wrong codes. This invitation is locked. Please send a new request to teach.');
            }

            $accessRequest->update(['method' => $method]);
        });
    }

    /**
     * Create the instructor account and profile as Pending Approval and use up the invitation.
     *
     * The applicant gets no usable password: they choose one from the email sent on approval.
     *
     * @param  array{full_name: string, phone: string, qualification: string, institution: string, skills: string, years_experience: int|string, bio: string}  $details
     *
     * @throws ValidationException
     */
    public function submitApplication(InstructorAccessRequest $accessRequest, array $details, UploadedFile $cv): User
    {
        $cvPath = $cv->store(self::CV_DIRECTORY, 'local');

        try {
            return DB::transaction(function () use ($accessRequest, $details, $cvPath): User {
                $accessRequest = InstructorAccessRequest::lockForUpdate()->findOrFail($accessRequest->id);

                if (! $accessRequest->isApproved() || $accessRequest->is_used) {
                    $this->fail('This invitation has already been used.', 'application');
                }

                if (User::where('email', $accessRequest->email)->exists()) {
                    $this->fail('An account with this email already exists.', 'application');
                }

                $user = new User([
                    'full_name' => $details['full_name'],
                    'email' => $accessRequest->email,
                    'phone' => $details['phone'],
                    'bio' => $details['bio'],
                    'password' => Str::random(40),
                    'role' => UserRole::Instructor,
                    'is_active' => true,
                ]);
                // The email was proven by the invitation code.
                $user->email_verified_at = now();
                $user->save();

                $user->instructorProfile()->create([
                    'qualification' => $details['qualification'],
                    'institution' => $details['institution'],
                    'skills' => $details['skills'],
                    'years_experience' => (int) $details['years_experience'],
                    'cv_file' => $cvPath,
                    'status' => InstructorProfile::STATUS_PENDING,
                ]);

                $accessRequest->update([
                    'is_used' => true,
                    'used_at' => now(),
                ]);

                return $user;
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($cvPath);

            throw $exception;
        }
    }

    /**
     * @throws ValidationException
     */
    private function ensurePending(InstructorAccessRequest $accessRequest): void
    {
        if (! $accessRequest->isPending()) {
            throw ValidationException::withMessages([
                'request' => 'This request has already been decided.',
            ]);
        }
    }

    /**
     * @throws ValidationException
     */
    private function fail(string $message, string $field = 'code'): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
