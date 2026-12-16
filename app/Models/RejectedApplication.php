<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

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

    protected $casts = [
        'applied_at' => 'datetime',
        'rejected_at' => 'datetime',
    ];

    public function rejecter()
    {
        return $this->belongsTo(User::class, 'rejected_by');
    }
}