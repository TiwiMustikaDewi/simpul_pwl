<?php

namespace App\Models;

use App\Support\ApplicationCode;
use App\Support\KpPeriod;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Auth;

class Internship extends Model
{
    use HasFactory;

    protected $fillable = [
        'application_code',
        'student_id',
        'company_id',
        'supervisor_id',
        'group_id',
        'type',
        'title',
        'start_date',
        'end_date',
        'academic_year',
        'kp_period',
        'status',
        'admin_note',
        'student_rejection_reason',
        'krs_path',
        'transcript_path',
        'recommendation_letter_path',
        'letter_number',
        'letter_issued_at',
        'company_confirmed_at',
        'company_confirmation_type',
        'company_confirmation_status',
        'company_confirmation_letter_path',
        'company_confirmation_verified_at',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'kp_period' => 'integer',
            'letter_issued_at' => 'datetime',
            'company_confirmed_at' => 'datetime',
            'company_confirmation_verified_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Internship $internship): void {
            if (! $internship->academic_year || ! $internship->kp_period) {
                $resolved = KpPeriod::resolve(
                    $internship->start_date?->format('Y-m-d'),
                    $internship->academic_year,
                    $internship->kp_period ? (int) $internship->kp_period : null
                );
                $internship->academic_year = $resolved['academic_year'];
                $internship->kp_period = $resolved['kp_period'];
            }
        });

        static::created(function (Internship $internship): void {
            if (is_string($internship->application_code) && trim($internship->application_code) !== '') {
                return;
            }

            $groupCode = null;
            if ($internship->group_id !== null) {
                $groupCode = self::query()
                    ->where('group_id', $internship->group_id)
                    ->where('id', '!=', $internship->id)
                    ->whereNotNull('application_code')
                    ->orderBy('id')
                    ->value('application_code');
            }

            $internship->application_code = ApplicationCode::format((int) $internship->id, $groupCode);
            $internship->saveQuietly();
        });
    }

    public function applicationCode(): string
    {
        return ApplicationCode::format((int) $this->id, $this->application_code);
    }

    public function periodLabel(): string
    {
        return KpPeriod::formatLabel(
            $this->academic_year,
            $this->kp_period,
            $this->start_date?->format('Y-m-d')
        );
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(Supervisor::class);
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(InternshipGroup::class, 'group_id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(InternshipLog::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(InternshipReport::class);
    }

    public function experiences(): HasMany
    {
        return $this->hasMany(InternshipExperience::class);
    }

    public function experience(): HasOne
    {
        $studentId = Auth::user()?->student?->id;

        return $this->hasOne(InternshipExperience::class)
            ->when(
                $studentId !== null,
                fn ($query) => $query->where('student_id', $studentId)
            );
    }

    public function experienceForStudent(?int $studentId): ?InternshipExperience
    {
        if ($studentId === null) {
            return null;
        }

        if ($this->relationLoaded('experiences')) {
            return $this->experiences->firstWhere('student_id', $studentId);
        }

        return $this->experiences()->where('student_id', $studentId)->first();
    }

    public function sidang(): HasOne
    {
        return $this->hasOne(SidangKp::class);
    }
}
