<?php

namespace App\Models;

use Database\Factories\CourseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Facades\Storage;

class Course extends Model
{
    /** @use HasFactory<CourseFactory> */
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'course_code',
        'title',
        'description',
        'category_id',
        'instructor_id',
        'price',
        'thumbnail',
        'status',
        'rejection_reason',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * The instructor who created the course. Access is decided by the teaching team in instructors().
     */
    public function instructor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'instructor_id');
    }

    /**
     * The teaching team: every instructor here has the same access to the course.
     */
    public function instructors(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'course_instructor')->withTimestamps()->orderBy('full_name');
    }

    public function isTaughtBy(User $user): bool
    {
        if (! $user->isInstructor()) {
            return false;
        }

        return $this->relationLoaded('instructors')
            ? $this->instructors->contains($user)
            : $this->instructors()->whereKey($user->id)->exists();
    }

    /**
     * Courses taught by the given instructor.
     *
     * @param  Builder<Course>  $query
     */
    public function scopeTaughtBy(Builder $query, User|int $instructor): void
    {
        $instructorId = $instructor instanceof User ? $instructor->id : $instructor;

        $query->whereHas('instructors', fn (Builder $team) => $team->whereKey($instructorId));
    }

    /**
     * The team's names for display, e.g. "Rahim Uddin and Nusrat Jahan".
     */
    public function instructorNames(): string
    {
        return $this->instructors->pluck('full_name')->join(', ', ' and ');
    }

    public function lessons(): HasMany
    {
        return $this->hasMany(Lesson::class)->orderBy('display_order');
    }

    public function assignments(): HasManyThrough
    {
        return $this->hasManyThrough(Assignment::class, Lesson::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /**
     * @param  Builder<Course>  $query
     */
    public function scopeApproved(Builder $query): void
    {
        $query->where('status', self::STATUS_APPROVED);
    }

    /**
     * Adds reviews_avg_rating and reviews_count to each course.
     *
     * @param  Builder<Course>  $query
     */
    public function scopeWithRatings(Builder $query): void
    {
        $query->withAvg('reviews', 'rating')->withCount('reviews');
    }

    /**
     * Average rating rounded to one decimal, or null when there are no reviews yet.
     */
    public function averageRating(): ?float
    {
        $average = $this->reviews_avg_rating ?? $this->reviews()->avg('rating');

        return $average === null ? null : round((float) $average, 1);
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    public function isRejected(): bool
    {
        return $this->status === self::STATUS_REJECTED;
    }

    public function isFree(): bool
    {
        return (float) $this->price === 0.0;
    }

    /**
     * "Free" or the price in taka, e.g. "৳1,500".
     */
    public function formattedPrice(): string
    {
        if ($this->isFree()) {
            return 'Free';
        }

        $price = (float) $this->price;

        return '৳'.number_format($price, fmod($price, 1.0) === 0.0 ? 0 : 2);
    }

    public function thumbnailUrl(): ?string
    {
        return $this->thumbnail ? Storage::disk('public')->url($this->thumbnail) : null;
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_APPROVED => 'Approved',
            self::STATUS_REJECTED => 'Rejected',
            default => 'Pending review',
        };
    }

    /**
     * Bootstrap colour for the status badge.
     */
    public function statusColor(): string
    {
        return match ($this->status) {
            self::STATUS_APPROVED => 'success',
            self::STATUS_REJECTED => 'danger',
            default => 'warning',
        };
    }
}
