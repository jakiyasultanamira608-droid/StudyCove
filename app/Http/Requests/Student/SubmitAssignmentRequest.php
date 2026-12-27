<?php

namespace App\Http\Requests\Student;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Upload or replace the file for an assignment (FR-14). Who may do it is checked by AssignmentPolicy.
 */
class SubmitAssignmentRequest extends FormRequest
{
    public const MAX_FILE_KB = 10240;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * Each assignment form on the lesson page has its own error bag.
     */
    protected function prepareForValidation(): void
    {
        $this->errorBag = 'submit'.$this->route('assignment')->id;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,zip,txt,jpg,jpeg,png', 'max:'.self::MAX_FILE_KB],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.required' => 'Please choose a file to submit.',
            'file.mimes' => 'The file must be PDF, DOC, DOCX, PPT, PPTX, XLS, XLSX, ZIP, TXT, JPG or PNG.',
            'file.max' => 'The file must not be larger than 10 MB.',
        ];
    }
}
