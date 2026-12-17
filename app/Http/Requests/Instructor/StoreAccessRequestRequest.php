<?php

namespace App\Http\Requests\Instructor;

use App\Models\InstructorAccessRequest;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreAccessRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * An email that already belongs to a user, already has a pending request,
     * or already has an unused invitation cannot request again (FR-05, step 1).
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => [
                'required', 'string', 'email', 'max:255',
                'unique:users,email',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $hasPendingRequest = InstructorAccessRequest::pending()->where('email', $value)->exists();

                    if ($hasPendingRequest) {
                        $fail('You already have a request waiting for review. We will email you once it is decided.');

                        return;
                    }

                    $hasOpenInvitation = InstructorAccessRequest::where('email', $value)
                        ->where('status', InstructorAccessRequest::STATUS_APPROVED)
                        ->where('is_used', false)
                        ->where('expires_at', '>', now())
                        ->exists();

                    if ($hasOpenInvitation) {
                        $fail('Your request was already approved. Please check your email for the invitation link and code.');
                    }
                },
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.unique' => 'This email already has a StudyCove account. Please sign in, or use a different email to teach.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => strtolower(trim((string) $this->input('email'))),
        ]);
    }
}
