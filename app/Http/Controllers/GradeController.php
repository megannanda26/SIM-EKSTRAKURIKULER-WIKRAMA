<?php

namespace App\Http\Controllers;

use App\Exports\GradesExport;
use App\Models\Activity;
use App\Models\Attendance;
use App\Models\Extracurricular;
use App\Models\Grade;
use App\Models\GradeLock;
use App\Models\GradingPeriod;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class GradeController extends Controller
{
    /**
     * Halaman penilaian akhir semester (dipakai bersama oleh admin dan pembina).
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $isAdmin = $user->isAdmin();

        $extracurriculars = $this->accessibleExtracurriculars($request)->get();
        $periods = GradingPeriod::query()->orderByDesc('academic_year')->orderByDesc('semester')->get();

        $period = $request->filled('grading_period_id')
            ? $periods->firstWhere('id', (int) $request->query('grading_period_id'))
            : ($periods->firstWhere('is_active', true) ?? $periods->first());

        if ($request->filled('extracurricular_id')) {
            $requestedId = (int) $request->query('extracurricular_id');
            $extracurricular = $extracurriculars->firstWhere('id', $requestedId);

            if (! $extracurricular && ! $isAdmin && Extracurricular::whereKey($requestedId)->exists()) {
                abort(403, 'Anda tidak memiliki hak untuk menilai ekstrakurikuler ini.');
            }
        } else {
            $extracurricular = $extracurriculars->first();
        }

        $students = collect();
        $gradeClasses = collect();
        $grades = collect();
        $attendanceSummary = [];
        $totalActivities = 0;
        $isLocked = false;

        if ($period && $extracurricular) {
            $students = $this->rosterFor($extracurricular);
            $gradeClasses = $students->pluck('grade_class')
                ->filter(fn (?string $grade): bool => filled($grade) && $grade !== '-')
                ->unique()
                ->sort()
                ->values();
            $grades = Grade::query()
                ->with('grader')
                ->where('grading_period_id', $period->id)
                ->where('extracurricular_id', $extracurricular->id)
                ->get()
                ->keyBy('student_id');
            $totalActivities = Activity::where('extracurricular_id', $extracurricular->id)->count();
            $attendanceSummary = $this->attendanceSummaryFor($extracurricular, $students);
            $isLocked = $this->isLocked($period, $extracurricular);
        }

        $routePrefix = $isAdmin ? 'admin' : 'instructor';
        $canEdit = $period && $extracurricular && (! $isLocked || $isAdmin);

        return view('grades.index', compact(
            'extracurriculars',
            'extracurricular',
            'periods',
            'period',
            'students',
            'gradeClasses',
            'grades',
            'attendanceSummary',
            'totalActivities',
            'isLocked',
            'isAdmin',
            'canEdit',
            'routePrefix',
        ));
    }

    /**
     * Simpan nilai akhir semester seluruh siswa pada satu ekskul.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'grading_period_id' => ['required', 'exists:grading_periods,id'],
            'extracurricular_id' => ['required', 'exists:extracurriculars,id'],
            'grades' => ['nullable', 'array'],
            'grades.*.score' => ['nullable', 'integer', 'between:0,100'],
            'grades.*.note' => ['nullable', 'string', 'max:500'],
        ], [
            'grades.*.score.integer' => 'Nilai harus berupa angka bulat.',
            'grades.*.score.between' => 'Nilai harus berada di antara 0 sampai 100.',
            'grades.*.note.max' => 'Catatan maksimal 500 karakter.',
        ]);

        $user = $request->user();
        $extracurricular = Extracurricular::findOrFail($validated['extracurricular_id']);
        $period = GradingPeriod::findOrFail($validated['grading_period_id']);

        $this->authorizeAccess($request, $extracurricular);

        if ($this->isLocked($period, $extracurricular) && ! $user->isAdmin()) {
            return back()->with('error', 'Nilai ekskul ini sudah dikunci. Hubungi admin untuk membuka kunci.');
        }

        $memberIds = $this->rosterFor($extracurricular)->pluck('id')->all();

        foreach ($validated['grades'] ?? [] as $studentId => $data) {
            $studentId = (int) $studentId;

            if (! in_array($studentId, $memberIds, true)) {
                continue;
            }

            $score = isset($data['score']) && $data['score'] !== '' ? (int) $data['score'] : null;
            $note = isset($data['note']) ? trim((string) $data['note']) : '';

            $key = [
                'grading_period_id' => $period->id,
                'student_id' => $studentId,
                'extracurricular_id' => $extracurricular->id,
            ];

            if ($score === null && $note === '') {
                Grade::where($key)->delete();

                continue;
            }

            Grade::updateOrCreate($key, [
                'score' => $score,
                'note' => $note !== '' ? $note : null,
                'graded_by' => $user->id,
            ]);
        }

        return redirect()
            ->route(($user->isAdmin() ? 'admin' : 'instructor').'.grades.index', [
                'grading_period_id' => $period->id,
                'extracurricular_id' => $extracurricular->id,
            ])
            ->with('success', 'Nilai '.$extracurricular->name.' ('.$period->label().') berhasil disimpan!');
    }

    /**
     * Kunci nilai satu ekskul, atau seluruh ekskul bila extracurricular_id tidak dikirim (admin).
     */
    public function lock(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'grading_period_id' => ['required', 'exists:grading_periods,id'],
            'extracurricular_id' => ['nullable', 'exists:extracurriculars,id'],
        ]);

        $period = GradingPeriod::findOrFail($validated['grading_period_id']);

        $targets = isset($validated['extracurricular_id'])
            ? Extracurricular::whereKey($validated['extracurricular_id'])->get()
            : Extracurricular::all();

        foreach ($targets as $target) {
            GradeLock::updateOrCreate(
                ['grading_period_id' => $period->id, 'extracurricular_id' => $target->id],
                ['locked_by' => $request->user()->id, 'locked_at' => now()],
            );
        }

        return back()->with('success', 'Nilai '.($targets->count() === 1 ? $targets->first()->name : 'seluruh ekskul').' ('.$period->label().') berhasil dikunci.');
    }

    /**
     * Buka kembali kunci nilai satu ekskul.
     */
    public function unlock(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'grading_period_id' => ['required', 'exists:grading_periods,id'],
            'extracurricular_id' => ['required', 'exists:extracurriculars,id'],
        ]);

        GradeLock::where('grading_period_id', $validated['grading_period_id'])
            ->where('extracurricular_id', $validated['extracurricular_id'])
            ->delete();

        return back()->with('success', 'Kunci nilai berhasil dibuka.');
    }

    /**
     * Ekspor rekap nilai ke Excel (khusus admin).
     */
    public function export(Request $request): BinaryFileResponse|RedirectResponse
    {
        $period = $request->filled('grading_period_id')
            ? GradingPeriod::find((int) $request->query('grading_period_id'))
            : GradingPeriod::active();

        if (! $period) {
            return back()->with('error', 'Pilih periode penilaian terlebih dahulu.');
        }

        $extracurricularId = $request->filled('extracurricular_id') ? (int) $request->query('extracurricular_id') : null;

        $filename = 'Nilai-Ekskul-'.Str::slug($period->label()).'-'.date('Ymd').'.xlsx';

        return Excel::download(new GradesExport($period, $extracurricularId), $filename);
    }

    /**
     * Ekskul yang boleh dinilai oleh pengguna saat ini.
     *
     * @return Builder<Extracurricular>|HasMany<Extracurricular, User>
     */
    private function accessibleExtracurriculars(Request $request)
    {
        $user = $request->user();

        return $user->isAdmin()
            ? Extracurricular::query()->orderBy('name')
            : $user->extracurriculars()->orderBy('name');
    }

    private function authorizeAccess(Request $request, Extracurricular $extracurricular): void
    {
        $user = $request->user();

        if (! $user->isAdmin() && $extracurricular->user_id !== $user->id) {
            abort(403, 'Anda tidak memiliki hak untuk menilai ekstrakurikuler ini.');
        }
    }

    private function isLocked(GradingPeriod $period, Extracurricular $extracurricular): bool
    {
        return GradeLock::where('grading_period_id', $period->id)
            ->where('extracurricular_id', $extracurricular->id)
            ->exists();
    }

    /**
     * Siswa yang aktif (accepted) pada suatu ekskul.
     *
     * @return Collection<int, Student>
     */
    private function rosterFor(Extracurricular $extracurricular): Collection
    {
        return Student::query()
            ->whereHas('extracurriculars', function ($query) use ($extracurricular): void {
                $query->where('extracurriculars.id', $extracurricular->id)
                    ->where('extracurricular_student.registration_status', 'accepted');
            })
            ->orderBy('full_name')
            ->get();
    }

    /**
     * Rekap kehadiran tiap siswa pada seluruh kegiatan ekskul sebagai bahan pertimbangan nilai.
     *
     * @param  Collection<int, Student>  $students
     * @return array<int, array{hadir: int, izin: int, sakit: int, alpa: int, percent: int}>
     */
    private function attendanceSummaryFor(Extracurricular $extracurricular, Collection $students): array
    {
        $totalActivities = Activity::where('extracurricular_id', $extracurricular->id)->count();

        $counts = Attendance::query()
            ->whereIn('student_id', $students->pluck('id'))
            ->whereHas('activity', fn ($query) => $query->where('extracurricular_id', $extracurricular->id))
            ->get()
            ->groupBy('student_id');

        $summary = [];

        foreach ($students as $student) {
            $rows = $counts->get($student->id, collect());
            $hadir = $rows->where('status', 'hadir')->count();

            $summary[$student->id] = [
                'hadir' => $hadir,
                'izin' => $rows->where('status', 'izin')->count(),
                'sakit' => $rows->where('status', 'sakit')->count(),
                'alpa' => $rows->where('status', 'alpa')->count(),
                'percent' => $totalActivities > 0 ? (int) round($hadir / $totalActivities * 100) : 0,
            ];
        }

        return $summary;
    }
}
