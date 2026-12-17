<?php

namespace App\Http\Requests\Instructor;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The instructor application form (FR-05). The email comes from the invitation and is not accepted here.
 */
class StoreInstructorApplicationRequest extends FormRequest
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
        return [
            'full_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'regex:/^01\d{9}$/'],
            'qualification' => ['required', 'string', 'max:255'],
            'institution' => ['required', 'string', 'max:255'],
            'skills' => ['required', 'string', 'max:1000'],
            'years_experience' => ['required', 'integer', 'min:0', 'max:60'],
            'bio' => ['required', 'string', 'max:500'],
            'cv' => ['required', 'file', 'mimes:pdf,doc,docx', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.regex' => 'The phone number must be 11 digits and start with 01.',
            'cv.mimes' => 'The CV must be a PDF, DOC or DOCX file.',
            'cv.max' => 'The CV must not be larger than 5 MB.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'years_experience' => 'years of experience',
            'cv' => 'CV',
        ];
    }
}
