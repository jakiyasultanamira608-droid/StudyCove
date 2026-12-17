<?php

namespace App\Models;

use Database\Factories\EnrollmentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Enrollment extends Model
{
    /** @use HasFactory<EnrollmentFactory> */
    use HasFactory;

    /** Paid course, not paid yet: only the free preview lessons are open. */
    public const STATUS_PENDING = 'pending';

    /** Free course, or paid course after a successful payment: every lesson is open. */
    public const STATUS_ACTIVE = 'active';

    /** How many lessons a pending enrollment may open (FR-11). */
    public const PREVIEW_LESSONS = 2;

    protected $fillable = [
        'user_id',
        'course_id',
        'status',
        'enrolled_at',
        'paid_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'enrolled_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }
}
