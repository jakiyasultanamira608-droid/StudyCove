<?php

namespace App\Policies;

use App\Models\Payment;
use App\Models\User;

class PaymentPolicy
{
    /**
     * Only the student who opened the checkout may confirm or cancel it.
     */
    public function pay(User $user, Payment $payment): bool
    {
        return $user->isStudent() && $payment->user_id === $user->id;
    }

    /**
     * A successful payment has an invoice, open to the student who paid and to the administrator.
     */
    public function viewInvoice(User $user, Payment $payment): bool
    {
        return $payment->isSuccessful() && ($user->isAdmin() || $payment->user_id === $user->id);
    }

    /**
     * The payment list is for the administrator (FR-20).
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }
}
