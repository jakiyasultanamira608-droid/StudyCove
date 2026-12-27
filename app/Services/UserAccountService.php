<?php

namespace App\Services;

use App\Models\User;
use App\UserRole;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Activating and deactivating accounts (FR-21).
 * Accounts are never deleted here: a deactivated user keeps their records but cannot sign in.
 */
class UserAccountService
{
    /**
     * @throws ValidationException
     */
    public function deactivate(User $admin, User $user): void
    {
        if ($user->is($admin)) {
            $this->fail('You cannot deactivate your own account.');
        }

        DB::transaction(function () use ($user): void {
            // Locking the admin rows stops two administrators deactivating each other at the same moment.
            $activeAdmins = User::where('role', UserRole::Admin)->where('is_active', true)->lockForUpdate()->pluck('id');

            if ($user->isAdmin() && $activeAdmins->count() <= 1 && $activeAdmins->contains($user->id)) {
                $this->fail('This is the last active administrator account, so it cannot be deactivated.');
            }

            $user->update(['is_active' => false]);
        });

        $this->signOutEverywhere($user);
    }

    public function activate(User $user): void
    {
        $user->update(['is_active' => true]);
    }

    /**
     * End the user's open sessions now. Any session that is left (or a "remember me" cookie)
     * is stopped on its next request by the EnsureAccountCanUseApp middleware.
     */
    private function signOutEverywhere(User $user): void
    {
        if (config('session.driver') === 'database') {
            DB::connection(config('session.connection'))
                ->table(config('session.table', 'sessions'))
                ->where('user_id', $user->id)
                ->delete();
        }

        $user->forceFill(['remember_token' => null])->saveQuietly();
    }

    /**
     * @throws ValidationException
     */
    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['account' => $message]);
    }
}
