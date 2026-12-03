<?php

namespace App\Models;

use App\Support\ApplicationCode;
use App\Support\KpPeriod;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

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
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'kp_period' => 'integer',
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

    public function experience(): HasOne
    {
        return $this->hasOne(InternshipExperience::class);
    }

    public function sidang(): HasOne
    {
        return $this->hasOne(SidangKp::class);
    }
}
