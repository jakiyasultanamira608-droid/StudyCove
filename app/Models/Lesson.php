<?php

namespace App\Models;

use Database\Factories\LessonFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Lesson extends Model
{
    /** @use HasFactory<LessonFactory> */
    use HasFactory;

    /** Lesson files are kept on the private disk in this folder (FR-09). */
    public const ATTACHMENT_DIRECTORY = 'lesson-attachments';

    protected $fillable = [
        'course_id',
        'title',
        'content',
        'video_url',
        'attachment',
        'display_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'display_order' => 'integer',
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class);
    }

    public function progress(): HasMany
    {
        return $this->hasMany(LessonProgress::class);
    }

    public function attachmentName(): ?string
    {
        return $this->attachment ? basename($this->attachment) : null;
    }

    public function attachmentExtension(): ?string
    {
        return $this->attachment ? strtolower(pathinfo($this->attachment, PATHINFO_EXTENSION)) : null;
    }

    public function attachmentIcon(): string
    {
        return match ($this->attachmentExtension()) {
            'mp4', 'webm', 'mov' => 'bi-file-earmark-play',
            'pdf' => 'bi-file-earmark-pdf',
            'pptx' => 'bi-file-earmark-slides',
            'docx' => 'bi-file-earmark-word',
            default => 'bi-file-earmark',
        };
    }
}
