<?php

namespace Database\Seeders;

use App\Models\GradingPeriod;
use Illuminate\Database\Seeder;

class GradingPeriodSeeder extends Seeder
{
    /**
     * Buat periode penilaian aktif default jika belum tersedia.
     */
    public function run(): void
    {
        $period = GradingPeriod::firstOrCreate(
            [
                'academic_year' => '2026/2027',
                'semester' => 'Ganjil',
            ],
            [
                'is_active' => true,
            ]
        );

        if (! GradingPeriod::where('is_active', true)->exists()) {
            $period->activate();
        }
    }
}
