<?php

namespace App\Models;

use Database\Factories\SubmissionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A student's file for an assignment, and the instructor's grade (FR-14, FR-15).
 */
class Submission extends Model
{
    /** @use HasFactory<SubmissionFactory> */
    use HasFactory;

    /** Folder on the private "local" disk. */
    public const FILE_DIRECTORY = 'submissions';

    /** The submissions table has only submitted_at and graded_at, as in the ERD. */
    public $timestamps = false;

    protected $fillable = [
        'assignment_id',
        'user_id',
        'file_path',
        'grade',
        'feedback',
        'graded_at',
        'submitted_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'grade' => 'decimal:2',
            'graded_at' => 'datetime',
            'submitted_at' => 'datetime',
        ];
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isGraded(): bool
    {
        return $this->grade !== null;
    }

    /**
     * The grade without needless zeros: 87, 87.5 or 87.25.
     */
    public function formattedGrade(): ?string
    {
        if ($this->grade === null) {
            return null;
        }

        return rtrim(rtrim(number_format((float) $this->grade, 2, '.', ''), '0'), '.');
    }

    public function fileName(): string
    {
        return basename($this->file_path);
    }

    public function fileIcon(): string
    {
        return match (strtolower(pathinfo($this->file_path, PATHINFO_EXTENSION))) {
            'pdf' => 'bi-file-earmark-pdf',
            'doc', 'docx', 'txt' => 'bi-file-earmark-text',
            'ppt', 'pptx' => 'bi-file-earmark-slides',
            'xls', 'xlsx' => 'bi-file-earmark-spreadsheet',
            'zip' => 'bi-file-earmark-zip',
            'jpg', 'jpeg', 'png' => 'bi-file-earmark-image',
            default => 'bi-file-earmark',
        };
    }
}
