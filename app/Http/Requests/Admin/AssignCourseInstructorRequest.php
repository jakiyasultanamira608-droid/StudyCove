<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class AssignCourseInstructorRequest extends FormRequest
{
    /**
     * Errors show in the course page's "Teaching team" card.
     *
     * @var string
     */
    protected $errorBag = 'team';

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
            'instructor_id' => ['required', 'integer'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'instructor_id.required' => 'Choose an instructor to add.',
        ];
    }
}
