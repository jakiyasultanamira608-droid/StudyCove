<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Archive of rejected instructor applications (FR-05, step 7).
 */
class RejectedApplication extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'full_name',
        'email',
        'phone',
        'qualification',
        'institution',
        'skills',
        'years_experience',
        'bio',
        'cv_file',
        'applied_at',
        'rejected_at',
        'rejected_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'applied_at' => 'datetime',
            'rejected_at' => 'datetime',
        ];
    }

    public function rejecter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rejected_by');
    }
}
