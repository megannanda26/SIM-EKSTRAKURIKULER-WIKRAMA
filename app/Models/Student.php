<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

class Student extends Model
{
    use HasFactory;

    /**
     * Bobot tingkat kejuaraan untuk pengurutan siswa berprestasi.
     *
     * @var array<string, int>
     */
    public const ACHIEVEMENT_LEVEL_WEIGHTS = [
        'Internasional' => 6,
        'Nasional' => 5,
        'Provinsi' => 4,
        'Kota/Kabupaten' => 3,
        'Kecamatan' => 2,
        'Sekolah' => 1,
    ];

    protected $fillable = [
        'user_id',
        'nis',
        'full_name',
        'grade_class',
        'gender',
        'phone_number',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function extracurriculars(): BelongsToMany
    {
        return $this->belongsToMany(Extracurricular::class, 'extracurricular_student')
            ->using(ExtracurricularStudent::class)
            ->withPivot(['id', 'registration_status', 'registration_reason', 'exit_reason', 'registered_at'])
            ->withTimestamps();
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(ExtracurricularStudent::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function achievements(): BelongsToMany
    {
        return $this->belongsToMany(Achievement::class, 'achievement_student')->withTimestamps();
    }

    public function grades(): HasMany
    {
        return $this->hasMany(Grade::class);
    }

    /**
     * Ambil daftar siswa berprestasi teratas berdasarkan jumlah prestasi terbanyak,
     * tingkat kejuaraan tertinggi, dan tanggal diraih terbaru.
     *
     * @return Collection<int, self>
     */
    public static function topAchievers(int $limit = 4): Collection
    {
        /** @var EloquentCollection<int, self> $students */
        $students = static::query()
            ->has('achievements')
            ->withCount('achievements')
            ->with([
                'user',
                'achievements' => fn ($query) => $query->with('extracurricular')->latest('achieved_date'),
            ])
            ->get();

        return $students
            ->sort(function (self $a, self $b): int {
                if ($a->achievements_count !== $b->achievements_count) {
                    return $b->achievements_count <=> $a->achievements_count;
                }

                $maxWeightA = $a->highestAchievementWeight();
                $maxWeightB = $b->highestAchievementWeight();

                if ($maxWeightA !== $maxWeightB) {
                    return $maxWeightB <=> $maxWeightA;
                }

                $latestA = $a->achievements->max(fn (Achievement $item) => $item->achieved_date?->timestamp ?? 0) ?? 0;
                $latestB = $b->achievements->max(fn (Achievement $item) => $item->achieved_date?->timestamp ?? 0) ?? 0;

                if ($latestA !== $latestB) {
                    return $latestB <=> $latestA;
                }

                return strcmp($a->full_name, $b->full_name);
            })
            ->take($limit)
            ->values();
    }

    /**
     * Bobot tingkat kejuaraan tertinggi yang pernah diraih siswa ini.
     */
    public function highestAchievementWeight(): int
    {
        return (int) ($this->achievements
            ->map(fn (Achievement $item): int => self::ACHIEVEMENT_LEVEL_WEIGHTS[$item->level] ?? 0)
            ->max() ?? 0);
    }

    /**
     * Urutkan prestasi siswa dari tingkat tertinggi lalu terbaru.
     *
     * @return Collection<int, Achievement>
     */
    public function rankedAchievements(): Collection
    {
        return $this->achievements
            ->sort(function (Achievement $a, Achievement $b): int {
                $weightA = self::ACHIEVEMENT_LEVEL_WEIGHTS[$a->level] ?? 0;
                $weightB = self::ACHIEVEMENT_LEVEL_WEIGHTS[$b->level] ?? 0;

                if ($weightA !== $weightB) {
                    return $weightB <=> $weightA;
                }

                return ($b->achieved_date?->timestamp ?? 0) <=> ($a->achieved_date?->timestamp ?? 0);
            })
            ->values();
    }

    /**
     * Payload JSON riwayat prestasi siswa untuk modal profil di beranda.
     *
     * @return array{
     *     full_name: string,
     *     nis: string,
     *     grade_class: string,
     *     initial: string,
     *     photo_url: ?string,
     *     achievements_count: int,
     *     achievements: list<array{event_name: string, rank: string, level: string, achieved_date: string, extracurricular_name: string}>
     * }
     */
    public function toTopAchieverPayload(): array
    {
        $sorted = $this->rankedAchievements();

        return [
            'full_name' => $this->full_name,
            'nis' => $this->nis,
            'grade_class' => $this->grade_class && $this->grade_class !== '-' ? $this->grade_class : '-',
            'initial' => mb_strtoupper(mb_substr($this->full_name, 0, 1)),
            'photo_url' => $this->user?->profile_photo ? Storage::url($this->user->profile_photo) : null,
            'achievements_count' => (int) ($this->achievements_count ?? $sorted->count()),
            'achievements' => $sorted->map(fn (Achievement $item): array => [
                'event_name' => $item->event_name,
                'rank' => $item->rank,
                'level' => $item->level,
                'achieved_date' => $item->achieved_date ? $item->achieved_date->format('d M Y') : '-',
                'extracurricular_name' => $item->extracurricular?->name ?? '-',
            ])->all(),
        ];
    }

    /**
     * Ambil tingkat kelas numerik (10, 11, 12) dari string grade_class.
     */
    public function gradeLevel(): ?int
    {
        $normalized = strtoupper(trim((string) $this->grade_class));

        if (preg_match('/^(XII|12)(?:\b|[\s\-\/]|$)/', $normalized) === 1) {
            return 12;
        }

        if (preg_match('/^(XI|11)(?:\b|[\s\-\/]|$)/', $normalized) === 1) {
            return 11;
        }

        if (preg_match('/^(X|10)(?:\b|[\s\-\/]|$)/', $normalized) === 1) {
            return 10;
        }

        return null;
    }

    /**
     * Jumlah total ekskul wajib sesuai jenis kelamin (3 untuk laki-laki, 4 untuk perempuan).
     */
    public function expectedMandatoryCount(): int
    {
        return $this->gender === 'P' ? 4 : 3;
    }

    /**
     * Daftarkan otomatis siswa kelas X ke ekstrakurikuler Pramuka sebagai accepted.
     */
    public function enrollMandatoryPramuka(): ?ExtracurricularStudent
    {
        if ($this->gradeLevel() !== 10) {
            return null;
        }

        $pramuka = Extracurricular::findPramuka();

        if (! $pramuka) {
            return null;
        }

        $existing = $this->enrollments()
            ->where('extracurricular_id', $pramuka->id)
            ->first();

        if ($existing) {
            if ($existing->registration_status === 'rejected') {
                $existing->update([
                    'registration_status' => 'accepted',
                    'registered_at' => $existing->registered_at ?? now(),
                ]);
            }

            return $existing;
        }

        return $this->enrollments()->create([
            'extracurricular_id' => $pramuka->id,
            'registration_status' => 'accepted',
            'registered_at' => now(),
        ]);
    }

    /**
     * Periksa apakah siswa memenuhi syarat dan kuota untuk mendaftar ke ekskul tertentu.
     *
     * @return array{allowed: bool, reason: ?string}
     */
    public function canApplyTo(Extracurricular $extracurricular): array
    {
        $enrollments = $this->relationLoaded('enrollments')
            ? $this->enrollments
            : $this->enrollments()->with('extracurricular')->get();

        $sameEnrollment = $enrollments->firstWhere('extracurricular_id', $extracurricular->id);

        if ($sameEnrollment) {
            if ($sameEnrollment->registration_status === 'accepted') {
                return [
                    'allowed' => false,
                    'reason' => 'Anda sudah aktif terdaftar di ekstrakurikuler '.$extracurricular->name.'.',
                ];
            }

            if ($sameEnrollment->registration_status === 'pending') {
                return [
                    'allowed' => false,
                    'reason' => 'Pendaftaran Anda ke ekstrakurikuler '.$extracurricular->name.' sedang menunggu persetujuan.',
                ];
            }

            if ($sameEnrollment->registration_status === 'exit_request') {
                return [
                    'allowed' => false,
                    'reason' => 'Pengajuan keluar Anda dari ekstrakurikuler '.$extracurricular->name.' sedang diproses.',
                ];
            }
        }

        $activeEnrollments = $enrollments->where('registration_status', '!=', 'rejected');
        $grade = $this->gradeLevel();

        if ($extracurricular->category === Extracurricular::CATEGORY_KEPUTRIAN) {
            if ($this->gender !== 'P') {
                return [
                    'allowed' => false,
                    'reason' => 'Ekstrakurikuler Keputrian hanya khusus untuk siswi perempuan.',
                ];
            }

            $hasKeputrian = $activeEnrollments->contains(
                fn (ExtracurricularStudent $enrollment): bool => $enrollment->extracurricular?->category === Extracurricular::CATEGORY_KEPUTRIAN
            );

            if ($hasKeputrian) {
                return [
                    'allowed' => false,
                    'reason' => 'Anda sudah terdaftar atau sedang mengajukan 1 ekstrakurikuler Keputrian.',
                ];
            }

            return ['allowed' => true, 'reason' => null];
        }

        if ($extracurricular->category === Extracurricular::CATEGORY_PRODUKTIF) {
            if ($grade === null) {
                return [
                    'allowed' => false,
                    'reason' => 'Silakan lengkapi data kelas (X/XI) pada menu Edit Data Diri terlebih dahulu.',
                ];
            }

            if ($grade !== 11) {
                return [
                    'allowed' => false,
                    'reason' => 'Ekstrakurikuler Produktif hanya wajib dan tersedia untuk siswa kelas XI.',
                ];
            }

            $hasProduktif = $activeEnrollments->contains(
                fn (ExtracurricularStudent $enrollment): bool => $enrollment->extracurricular?->category === Extracurricular::CATEGORY_PRODUKTIF
            );

            if ($hasProduktif) {
                return [
                    'allowed' => false,
                    'reason' => 'Anda sudah terdaftar atau sedang mengajukan 1 ekstrakurikuler Produktif.',
                ];
            }

            return ['allowed' => true, 'reason' => null];
        }

        if ($extracurricular->category === Extracurricular::CATEGORY_SENI_BUDAYA) {
            $hasSeniBudaya = $activeEnrollments->contains(
                fn (ExtracurricularStudent $enrollment): bool => $enrollment->extracurricular?->category === Extracurricular::CATEGORY_SENI_BUDAYA
            );

            if ($hasSeniBudaya) {
                return [
                    'allowed' => false,
                    'reason' => 'Anda sudah terdaftar atau sedang mengajukan 1 ekstrakurikuler Seni Budaya.',
                ];
            }

            return ['allowed' => true, 'reason' => null];
        }

        // Kategori Extracurricular (ekskul biasa): kelas X punya slot terpisah untuk Pramuka + 1 ekskul biasa pilihan.
        if ($extracurricular->isPramuka()) {
            if ($grade === null) {
                return [
                    'allowed' => false,
                    'reason' => 'Silakan lengkapi data kelas (X/XI) pada menu Edit Data Diri terlebih dahulu.',
                ];
            }

            if ($grade === 10) {
                return ['allowed' => true, 'reason' => null];
            }
        }

        $hasRegularExtracurricular = $activeEnrollments->contains(function (ExtracurricularStudent $enrollment) use ($grade): bool {
            $ekskul = $enrollment->extracurricular;

            if (! $ekskul || $ekskul->category !== Extracurricular::CATEGORY_EXTRACURRICULAR) {
                return false;
            }

            if ($grade === 10 && $ekskul->isPramuka()) {
                return false;
            }

            return true;
        });

        if ($hasRegularExtracurricular) {
            return [
                'allowed' => false,
                'reason' => 'Anda sudah terdaftar atau sedang mengajukan 1 ekstrakurikuler.',
            ];
        }

        return ['allowed' => true, 'reason' => null];
    }

    /**
     * Daftar checklist slot ekskul wajib siswa sesuai tingkat kelas dan jenis kelamin.
     *
     * @return list<array{
     *     key: string,
     *     label: string,
     *     description: string,
     *     category: string,
     *     enrollment: ?ExtracurricularStudent,
     *     fulfilled: bool,
     *     in_progress: bool,
     *     is_mandatory_pramuka: bool
     * }>
     */
    public function mandatoryChecklist(): array
    {
        $enrollments = $this->relationLoaded('enrollments')
            ? $this->enrollments
            : $this->enrollments()->with('extracurricular')->get();

        $grade = $this->gradeLevel();

        $findSlot = function (callable $matcher) use ($enrollments): ?ExtracurricularStudent {
            $active = $enrollments
                ->where('registration_status', '!=', 'rejected')
                ->first($matcher);

            if ($active) {
                return $active;
            }

            return $enrollments->first($matcher);
        };

        $slots = [];

        // 1. Wajib 1 ekskul biasa (Extracurricular pilihan, di luar Pramuka untuk kelas X)
        $regularEnrollment = $findSlot(function (ExtracurricularStudent $enrollment) use ($grade): bool {
            $ekskul = $enrollment->extracurricular;

            if (! $ekskul || $ekskul->category !== Extracurricular::CATEGORY_EXTRACURRICULAR) {
                return false;
            }

            if ($grade === 10 && $ekskul->isPramuka()) {
                return false;
            }

            return true;
        });

        $slots[] = [
            'key' => 'extracurricular',
            'label' => 'Ekskul Biasa (Pilihan)',
            'description' => 'Wajib memilih 1 ekstrakurikuler umum sesuai minat.',
            'category' => Extracurricular::CATEGORY_EXTRACURRICULAR,
            'enrollment' => $regularEnrollment,
            'fulfilled' => $regularEnrollment?->registration_status === 'accepted',
            'in_progress' => in_array($regularEnrollment?->registration_status, ['pending', 'exit_request'], true),
            'is_mandatory_pramuka' => false,
        ];

        // 2. Wajib kelas: Pramuka (X) atau Produktif (XI)
        if ($grade === 10) {
            $pramukaEnrollment = $findSlot(
                fn (ExtracurricularStudent $enrollment): bool => (bool) $enrollment->extracurricular?->isPramuka()
            );

            $slots[] = [
                'key' => 'pramuka',
                'label' => 'Pramuka (Wajib Kelas X)',
                'description' => 'Ekstrakurikuler wajib otomatis untuk seluruh siswa kelas X.',
                'category' => Extracurricular::CATEGORY_EXTRACURRICULAR,
                'enrollment' => $pramukaEnrollment,
                'fulfilled' => $pramukaEnrollment?->registration_status === 'accepted',
                'in_progress' => in_array($pramukaEnrollment?->registration_status, ['pending', 'exit_request'], true),
                'is_mandatory_pramuka' => true,
            ];
        } elseif ($grade === 11) {
            $produktifEnrollment = $findSlot(
                fn (ExtracurricularStudent $enrollment): bool => $enrollment->extracurricular?->category === Extracurricular::CATEGORY_PRODUKTIF
            );

            $slots[] = [
                'key' => 'produktif',
                'label' => 'Ekskul Produktif (Wajib Kelas XI)',
                'description' => 'Wajib memilih 1 ekstrakurikuler bidang produktif.',
                'category' => Extracurricular::CATEGORY_PRODUKTIF,
                'enrollment' => $produktifEnrollment,
                'fulfilled' => $produktifEnrollment?->registration_status === 'accepted',
                'in_progress' => in_array($produktifEnrollment?->registration_status, ['pending', 'exit_request'], true),
                'is_mandatory_pramuka' => false,
            ];
        }

        // 3. Wajib 1 Seni Budaya (semua siswa)
        $seniBudayaEnrollment = $findSlot(
            fn (ExtracurricularStudent $enrollment): bool => $enrollment->extracurricular?->category === Extracurricular::CATEGORY_SENI_BUDAYA
        );

        $slots[] = [
            'key' => 'seni_budaya',
            'label' => 'Seni Budaya (Wajib)',
            'description' => 'Wajib memilih 1 ekstrakurikuler kategori Seni Budaya.',
            'category' => Extracurricular::CATEGORY_SENI_BUDAYA,
            'enrollment' => $seniBudayaEnrollment,
            'fulfilled' => $seniBudayaEnrollment?->registration_status === 'accepted',
            'in_progress' => in_array($seniBudayaEnrollment?->registration_status, ['pending', 'exit_request'], true),
            'is_mandatory_pramuka' => false,
        ];

        // 4. Wajib 1 Keputrian (khusus siswi perempuan)
        if ($this->gender === 'P') {
            $keputrianEnrollment = $findSlot(
                fn (ExtracurricularStudent $enrollment): bool => $enrollment->extracurricular?->category === Extracurricular::CATEGORY_KEPUTRIAN
            );

            $slots[] = [
                'key' => 'keputrian',
                'label' => 'Keputrian (Wajib Siswi)',
                'description' => 'Wajib memilih 1 ekstrakurikuler kategori Keputrian.',
                'category' => Extracurricular::CATEGORY_KEPUTRIAN,
                'enrollment' => $keputrianEnrollment,
                'fulfilled' => $keputrianEnrollment?->registration_status === 'accepted',
                'in_progress' => in_array($keputrianEnrollment?->registration_status, ['pending', 'exit_request'], true),
                'is_mandatory_pramuka' => false,
            ];
        }

        return $slots;
    }
}
