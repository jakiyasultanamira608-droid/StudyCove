<?php

namespace App\Http\Requests\Instructor;

use App\Models\Assignment;
use App\Models\Course;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/**
 * Create or edit an assignment (FR-14). Who may do it is checked by CoursePolicy in the controller.
 */
class AssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Course $course */
        $course = $this->route('course');

        $dueDate = ['required', 'date'];

        // A new due date must be in the future. Editing only the text of a closed assignment keeps its old date.
        if (! $this->keepsCurrentDueDate()) {
            $dueDate[] = 'after:now';
        }

        return [
            'lesson_id' => ['required', 'integer', Rule::exists('lessons', 'id')->where('course_id', $course->id)],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'due_date' => $dueDate,
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'lesson_id.required' => 'Please choose the lesson this assignment belongs to.',
            'lesson_id.exists' => 'Please choose a lesson from this course.',
            'due_date.after' => 'The due date must be in the future.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'lesson_id' => 'lesson',
            'due_date' => 'due date',
        ];
    }

    private function keepsCurrentDueDate(): bool
    {
        $assignment = $this->route('assignment');

        if (! $assignment instanceof Assignment || ! is_string($this->input('due_date'))) {
            return false;
        }

        try {
            return Carbon::parse($this->input('due_date'))->format('Y-m-d H:i') === $assignment->due_date->format('Y-m-d H:i');
        } catch (\Throwable) {
            return false;
        }
    }
}
