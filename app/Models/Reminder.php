<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A record that a student was reminded about an assignment, so each student is reminded only once (FR-16).
 */
class Reminder extends Model
{
    /** The reminders table has only sent_at, as in the ERD. */
    public $timestamps = false;

    protected $fillable = [
        'assignment_id',
        'user_id',
        'sent_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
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
}
