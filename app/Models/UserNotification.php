<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An in-app notification (FR-18). The link is a path inside StudyCove, such as /courses/3.
 *
 * Like an email inbox: is_seen turns true once the user opens the notifications list (the bell
 * count clears), and is_read only when they click the message or mark it as read (the highlight clears).
 */
class UserNotification extends Model
{
    protected $table = 'user_notifications';

    protected $fillable = [
        'user_id',
        'message',
        'link',
        'is_read',
        'is_seen',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_read' => 'boolean',
            'is_seen' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Send the same notification to every instructor teaching the course.
     */
    public static function notifyTeachingTeam(Course $course, string $message, string $link): void
    {
        foreach ($course->instructors()->pluck('users.id') as $instructorId) {
            self::create([
                'user_id' => $instructorId,
                'message' => $message,
                'link' => $link,
                'is_read' => false,
            ]);
        }
    }

    /**
     * @param  Builder<UserNotification>  $query
     */
    public function scopeUnread(Builder $query): void
    {
        $query->where('is_read', false);
    }

    /**
     * @param  Builder<UserNotification>  $query
     */
    public function scopeUnseen(Builder $query): void
    {
        $query->where('is_seen', false);
    }

    /**
     * Only follow links inside StudyCove, never to another website.
     */
    public function safeLink(): ?string
    {
        $link = $this->link;

        if (! is_string($link) || ! str_starts_with($link, '/') || str_starts_with($link, '//') || str_contains($link, '\\')) {
            return null;
        }

        return $link;
    }
}
