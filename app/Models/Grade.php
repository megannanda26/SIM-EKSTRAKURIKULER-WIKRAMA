<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Grade extends Model
{
    protected $fillable = [
        'grading_period_id',
        'student_id',
        'extracurricular_id',
        'score',
        'note',
        'graded_by',
    ];

    protected function casts(): array
    {
        return [
            'score' => 'integer',
        ];
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(GradingPeriod::class, 'grading_period_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function extracurricular(): BelongsTo
    {
        return $this->belongsTo(Extracurricular::class);
    }

    public function grader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'graded_by');
    }

    /**
     * Konversi nilai angka (0-100) menjadi predikat A/B/C/D.
     */
    public static function predicateFor(?int $score): string
    {
        return match (true) {
            $score === null => '-',
            $score >= 90 => 'A',
            $score >= 80 => 'B',
            $score >= 70 => 'C',
            default => 'D',
        };
    }

    public function predicate(): string
    {
        return self::predicateFor($this->score);
    }
}
