<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InstructorAccessRequest extends Model
{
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

    protected $casts = [
        'expires_at' => 'datetime',
        'used_at' => 'datetime',
        'decided_at' => 'datetime',
        'is_used' => 'boolean',
    ];

    public function decider()
    {
        return $this->belongsTo(User::class, 'decided_by');
    }
}