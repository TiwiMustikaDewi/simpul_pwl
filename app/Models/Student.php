<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Student extends Model
{
    use HasFactory;

    public const STATUSES = [
        'belum_kp' => 'Belum KP',
        'kp_aktif' => 'KP Aktif',
        'alumni' => 'Alumni',
        'nonaktif' => 'Nonaktif',
    ];

    protected $fillable = [
        'user_id',
        'npm',
        'faculty',
        'major',
        'phone',
        'status',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function internships(): HasMany
    {
        return $this->hasMany(Internship::class);
    }

    public function ledGroups(): HasMany
    {
        return $this->hasMany(InternshipGroup::class, 'leader_id');
    }

    public function memberGroups(): BelongsToMany
    {
        return $this->belongsToMany(
            InternshipGroup::class,
            'internship_group_members',
            'student_id',
            'group_id'
        )->withTimestamps();
    }

    public function experiences(): HasMany
    {
        return $this->hasMany(InternshipExperience::class);
    }
}
