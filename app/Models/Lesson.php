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

    /**
     * 1-based place of the lesson inside its course.
     */
    public function position(): int
    {
        return Lesson::where('course_id', $this->course_id)
            ->where('display_order', '<', $this->display_order)
            ->count() + 1;
    }

    /**
     * Whether a student with a pending (unpaid) enrollment may open this lesson.
     */
    public function isFreePreview(): bool
    {
        return $this->position() <= Enrollment::PREVIEW_LESSONS;
    }

    /**
     * A privacy-friendly embed address for YouTube links, or null for any other link.
     */
    public function youtubeEmbedUrl(): ?string
    {
        if ($this->video_url === null) {
            return null;
        }

        $pattern = '~^https?://(?:www\.|m\.)?(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/)|youtu\.be/)([A-Za-z0-9_-]{11})~';

        if (preg_match($pattern, $this->video_url, $matches) !== 1) {
            return null;
        }

        return 'https://www.youtube-nocookie.com/embed/'.$matches[1];
    }

    public function attachmentIsVideo(): bool
    {
        return in_array($this->attachmentExtension(), ['mp4', 'webm', 'mov'], true);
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
