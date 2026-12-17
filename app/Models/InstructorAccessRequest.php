<?php

namespace App\Models;

use Database\Factories\InstructorAccessRequestFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A guest's request to become an instructor (FR-05, steps 1-4).
 */
class InstructorAccessRequest extends Model
{
    /** @use HasFactory<InstructorAccessRequestFactory> */
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_DENIED = 'denied';

    /** The applicant opened the one-time link from the email. */
    public const METHOD_LINK = 'link';

    /** The applicant typed their email and the code on the "I have a code" page. */
    public const METHOD_CODE = 'code';

    public const MAX_ATTEMPTS = 5;

    public const INVITATION_LIFETIME_HOURS = 24;

    protected $fillable = [
        'email',
        'method',
        'status',
        'code_hash',
        'access_token',
        'expires_at',
        'attempts',
        'is_used',
        'used_at',
        'decided_by',
        'decided_at',
    ];

    protected $hidden = [
        'code_hash',
        'access_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'used_at' => 'datetime',
            'decided_at' => 'datetime',
            'is_used' => 'boolean',
            'attempts' => 'integer',
        ];
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    /**
     * @param  Builder<InstructorAccessRequest>  $query
     */
    public function scopePending(Builder $query): void
    {
        $query->where('status', self::STATUS_PENDING);
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    /**
     * Whether the emailed invitation can still be used to apply.
     */
    public function invitationIsOpen(): bool
    {
        return $this->isApproved() && ! $this->is_used && ! $this->isExpired();
    }

    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }
}
