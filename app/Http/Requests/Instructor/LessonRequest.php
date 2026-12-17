<?php

namespace App\Http\Requests\Instructor;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Create or edit a lesson (FR-09). Who may do it is checked by CoursePolicy in the controller.
 */
class LessonRequest extends FormRequest
{
    /** Largest lesson attachment in kilobytes (100 MB). */
    public const MAX_ATTACHMENT_KB = 102400;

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
            'title' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string', 'max:20000'],
            'video_url' => ['nullable', 'url:http,https', 'max:500'],
            'attachment' => ['nullable', 'file', 'mimes:mp4,webm,mov,pdf,pptx,docx', 'max:'.self::MAX_ATTACHMENT_KB],
            'remove_attachment' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'video_url.url' => 'The video link must be a full web address starting with http:// or https://.',
            'attachment.mimes' => 'The file must be MP4, WEBM, MOV, PDF, PPTX or DOCX.',
            'attachment.max' => 'The file must not be larger than 100 MB.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'video_url' => 'video link',
            'attachment' => 'file',
        ];
    }
}
