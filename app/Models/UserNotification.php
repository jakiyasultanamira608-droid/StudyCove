<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An in-app notification (FR-18). The link is a path inside StudyCove, such as /courses/3.
 */
class UserNotification extends Model
{
    protected $table = 'user_notifications';

    protected $fillable = [
        'user_id',
        'message',
        'link',
        'is_read',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_read' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @param  Builder<UserNotification>  $query
     */
    public function scopeUnread(Builder $query): void
    {
        $query->where('is_read', false);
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
