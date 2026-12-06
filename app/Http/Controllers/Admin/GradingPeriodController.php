<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GradingPeriod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class GradingPeriodController extends Controller
{
    /**
     * Tampilkan daftar periode penilaian (semester & tahun ajaran).
     */
    public function index(): View
    {
        $periods = GradingPeriod::query()
            ->withCount('grades')
            ->orderByDesc('academic_year')
            ->orderByDesc('semester')
            ->get();

        return view('admin.grading-periods.index', compact('periods'));
    }

    /**
     * Tambah periode penilaian baru.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'academic_year' => [
                'required',
                'regex:/^(\d{4})\/(\d{4})$/',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    [$start, $end] = array_map('intval', explode('/', (string) $value) + [1 => 0]);

                    if ($end !== $start + 1) {
                        $fail('Tahun ajaran harus berurutan, contoh: 2026/2027.');
                    }
                },
            ],
            'semester' => ['required', Rule::in(GradingPeriod::SEMESTER_OPTIONS)],
        ], [
            'academic_year.required' => 'Tahun ajaran wajib diisi.',
            'academic_year.regex' => 'Format tahun ajaran harus seperti 2026/2027.',
            'semester.required' => 'Semester wajib dipilih.',
            'semester.in' => 'Semester yang dipilih tidak valid.',
        ]);

        if (GradingPeriod::where($validated)->exists()) {
            return back()->withInput()->with('error', 'Periode tersebut sudah ada.');
        }

        $period = GradingPeriod::create($validated + ['is_active' => false]);

        if (GradingPeriod::count() === 1) {
            $period->activate();
        }

        return back()->with('success', 'Periode '.$period->label().' berhasil ditambahkan.');
    }

    /**
     * Jadikan periode terpilih sebagai periode penilaian aktif.
     */
    public function activate(GradingPeriod $gradingPeriod): RedirectResponse
    {
        $gradingPeriod->activate();

        return back()->with('success', $gradingPeriod->label().' sekarang menjadi periode aktif.');
    }

    /**
     * Hapus periode penilaian beserta nilai di dalamnya.
     */
    public function destroy(GradingPeriod $gradingPeriod): RedirectResponse
    {
        $label = $gradingPeriod->label();
        $gradingPeriod->delete();

        return back()->with('success', 'Periode '.$label.' berhasil dihapus.');
    }
}
