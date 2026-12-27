<?php

namespace App\Http\Requests\Instructor;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Grade a submission (FR-15). Who may do it is checked by SubmissionPolicy in the controller.
 */
class GradeSubmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Each grading form on the page has its own error bag, so errors show under the right student.
     */
    protected function prepareForValidation(): void
    {
        $this->errorBag = 'grade'.$this->route('submission')->id;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'grade' => ['required', 'numeric', 'min:0', 'max:100', 'decimal:0,2'],
            'feedback' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'grade.min' => 'The grade must be between 0 and 100.',
            'grade.max' => 'The grade must be between 0 and 100.',
            'grade.decimal' => 'The grade can have at most two decimal places.',
        ];
    }
}
