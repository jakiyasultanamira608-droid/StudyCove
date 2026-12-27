<?php

namespace App\Http\Requests\Instructor;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Reply to a review (FR-17). Who may do it is checked by ReviewPolicy.
 */
class ReplyReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Each reply form on the page has its own error bag, so errors show under the right review.
     */
    protected function prepareForValidation(): void
    {
        $this->errorBag = 'reply'.$this->route('review')->id;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'reply' => ['required', 'string', 'max:2000'],
        ];
    }
}
