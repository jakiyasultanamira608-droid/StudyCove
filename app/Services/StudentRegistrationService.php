<?php

namespace App\Services;

use App\Mail\RegistrationCodeMail;
use App\Models\User;
use App\UserRole;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Student self-registration with a 6-digit email code (FR-02).
 *
 * The pending registration is kept in the cache until the code is verified;
 * only then is the user row created.
 */
class StudentRegistrationService
{
    public const CODE_LIFETIME_MINUTES = 10;

    public const MAX_ATTEMPTS = 5;

    public const RESEND_COOLDOWN_SECONDS = 60;

    private const PENDING_LIFETIME_MINUTES = 60;

    /**
     * Store a pending registration and email a new code.
     *
     * @param  array{full_name: string, email: string, password: string}  $details
     */
    public function start(array $details): void
    {
        $email = Str::lower($details['email']);

        $this->sendCode($email, [
            'full_name' => $details['full_name'],
            'email' => $email,
            'password' => Hash::make($details['password']),
        ]);
    }

    /**
     * Email a fresh code for an existing pending registration.
     *
     * @throws ValidationException
     */
    public function resend(string $email): void
    {
        $pending = $this->pending($email);

        if ($pending === null) {
            throw ValidationException::withMessages([
                'code' => 'Your registration has expired. Please register again.',
            ]);
        }

        $secondsLeft = $this->secondsUntilResendAllowed($email);

        if ($secondsLeft > 0) {
            throw ValidationException::withMessages([
                'code' => "Please wait {$secondsLeft} seconds before asking for a new code.",
            ]);
        }

        $this->sendCode($email, $pending);
    }

    /**
     * Check the code and create the student account.
     *
     * @throws ValidationException
     */
    public function verify(string $email, string $code): User
    {
        return Cache::lock($this->key($email).':lock', 10)->block(5, function () use ($email, $code): User {
            $pending = $this->pending($email);

            if ($pending === null) {
                throw ValidationException::withMessages([
                    'code' => 'Your registration has expired. Please register again.',
                ]);
            }

            if ($pending['attempts'] >= self::MAX_ATTEMPTS) {
                throw ValidationException::withMessages([
                    'code' => 'Too many wrong codes. Please ask for a new code.',
                ]);
            }

            if (now()->getTimestamp() > $pending['expires_at']) {
                throw ValidationException::withMessages([
                    'code' => 'This code has expired. Please ask for a new code.',
                ]);
            }

            if (! Hash::check($code, $pending['code'])) {
                $pending['attempts']++;
                $this->store($email, $pending);

                $attemptsLeft = self::MAX_ATTEMPTS - $pending['attempts'];

                throw ValidationException::withMessages([
                    'code' => $attemptsLeft > 0
                        ? "That code is not correct. You have {$attemptsLeft} attempts left."
                        : 'Too many wrong codes. Please ask for a new code.',
                ]);
            }

            if (User::where('email', $email)->exists()) {
                $this->forget($email);

                throw ValidationException::withMessages([
                    'code' => 'An account with this email already exists. Please sign in.',
                ]);
            }

            $user = DB::transaction(function () use ($pending): User {
                $user = new User([
                    'full_name' => $pending['full_name'],
                    'email' => $pending['email'],
                    'password' => $pending['password'],
                    'role' => UserRole::Student,
                    'is_active' => true,
                ]);
                $user->email_verified_at = now();
                $user->save();

                return $user;
            });

            $this->forget($email);

            return $user;
        });
    }

    public function hasPending(string $email): bool
    {
        return $this->pending($email) !== null;
    }

    public function secondsUntilResendAllowed(string $email): int
    {
        $pending = $this->pending($email);

        if ($pending === null) {
            return 0;
        }

        return max(0, $pending['sent_at'] + self::RESEND_COOLDOWN_SECONDS - now()->getTimestamp());
    }

    /**
     * @param  array{full_name: string, email: string, password: string}  $details
     */
    private function sendCode(string $email, array $details): void
    {
        $code = (string) random_int(100000, 999999);

        $this->store($email, [
            'full_name' => $details['full_name'],
            'email' => $email,
            'password' => $details['password'],
            'code' => Hash::make($code),
            'expires_at' => now()->addMinutes(self::CODE_LIFETIME_MINUTES)->getTimestamp(),
            'attempts' => 0,
            'sent_at' => now()->getTimestamp(),
        ]);

        Mail::to($email)->queue(new RegistrationCodeMail($details['full_name'], $code, self::CODE_LIFETIME_MINUTES));
    }

    /**
     * @return array{full_name: string, email: string, password: string, code: string, expires_at: int, attempts: int, sent_at: int}|null
     */
    private function pending(string $email): ?array
    {
        return Cache::get($this->key($email));
    }

    /**
     * @param  array{full_name: string, email: string, password: string, code: string, expires_at: int, attempts: int, sent_at: int}  $pending
     */
    private function store(string $email, array $pending): void
    {
        Cache::put($this->key($email), $pending, now()->addMinutes(self::PENDING_LIFETIME_MINUTES));
    }

    private function forget(string $email): void
    {
        Cache::forget($this->key($email));
    }

    private function key(string $email): string
    {
        return 'student-registration:'.hash('sha256', Str::lower($email));
    }
}
