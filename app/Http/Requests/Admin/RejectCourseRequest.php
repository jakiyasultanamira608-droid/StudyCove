<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class RejectCourseRequest extends FormRequest
{
    /**
     * Errors are kept apart so the reject dialog can reopen with them.
     *
     * @var string
     */
    protected $errorBag = 'rejectCourse';

    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'rejection_reason' => ['required', 'string', 'min:10', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'rejection_reason.required' => 'Please tell the instructor why the course is rejected.',
            'rejection_reason.min' => 'Please give a little more detail (at least 10 characters).',
        ];
    }
}
