<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GradingPeriod extends Model
{
    public const SEMESTER_OPTIONS = ['Ganjil', 'Genap'];

    protected $fillable = [
        'academic_year',
        'semester',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function grades(): HasMany
    {
        return $this->hasMany(Grade::class);
    }

    public function locks(): HasMany
    {
        return $this->hasMany(GradeLock::class);
    }

    /**
     * Ambil periode penilaian yang sedang aktif.
     */
    public static function active(): ?self
    {
        return static::query()->where('is_active', true)->first();
    }

    /**
     * Jadikan periode ini satu-satunya periode aktif.
     */
    public function activate(): void
    {
        static::query()->where('id', '!=', $this->id)->update(['is_active' => false]);
        $this->update(['is_active' => true]);
    }

    public function label(): string
    {
        return 'Semester '.$this->semester.' '.$this->academic_year;
    }
}
