<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Extracurricular;
use App\Models\ExtracurricularStudent;
use App\Models\Student;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

class RegistrationController extends Controller
{
    /**
     * Tampilkan daftar pengajuan pendaftaran ekskul oleh siswa (HTML & server-side DataTables JSON).
     */
    public function index(Request $request): View|JsonResponse
    {
        if ($request->ajax() || $request->wantsJson()) {
            $query = ExtracurricularStudent::query()
                ->with(['student.user', 'extracurricular']);

            if (in_array($request->input('status'), ['pending', 'accepted', 'rejected', 'exit_request'], true)) {
                $query->where('registration_status', $request->input('status'));
            }

            if ($request->filled('extracurricular_id')) {
                $query->where('extracurricular_id', (int) $request->input('extracurricular_id'));
            }

            return DataTables::eloquent($query)
                ->addIndexColumn()
                ->addColumn('student_data', function (ExtracurricularStudent $registration): string {
                    $name = e($registration->student->full_name ?? '-');
                    $nis = e($registration->student->nis ?? '-');
                    $grade = e($registration->student->grade_class ?? '-');

                    return '<div class="font-bold text-slate-900">'.$name.'</div>'
                        .'<div class="text-xs text-slate-500">NIS: '.$nis.' | Kelas: '.$grade.'</div>';
                })
                ->addColumn('extracurricular_data', function (ExtracurricularStudent $registration): string {
                    $ekskulName = e($registration->extracurricular->name ?? '-');
                    $categoryBadge = $registration->extracurricular?->category
                        ? ' <span class="ml-1 inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-blue-50 text-blue-800 border border-blue-100">'.e($registration->extracurricular->category).'</span>'
                        : '';
                    $schedule = e($registration->extracurricular->schedule ?? '');

                    return '<span class="font-semibold text-indigo-700">'.$ekskulName.'</span>'
                        .$categoryBadge
                        .'<div class="text-xs text-slate-500">'.$schedule.'</div>';
                })
                ->addColumn('registered_at_formatted', fn (ExtracurricularStudent $registration): string => $registration->registered_at ? $registration->registered_at->format('d M Y, H:i') : '-')
                ->addColumn('reason_data', function (ExtracurricularStudent $registration): string {
                    $blocks = [];

                    if (filled($registration->exit_reason)) {
                        $blocks[] = '<div class="text-xs text-orange-800 bg-orange-50 border border-orange-200/80 rounded-lg px-2.5 py-1.5 max-w-xs">'
                            .'<span class="font-bold block text-[10px] uppercase tracking-wide text-orange-700">Alasan Keluar:</span>'
                            .'<span class="break-words">'.e($registration->exit_reason).'</span>'
                            .'</div>';
                    }

                    if (filled($registration->registration_reason)) {
                        $blocks[] = '<div class="text-xs text-slate-700 bg-slate-50 border border-slate-200/80 rounded-lg px-2.5 py-1.5 max-w-xs">'
                            .'<span class="font-bold block text-[10px] uppercase tracking-wide text-slate-500">Alasan Daftar:</span>'
                            .'<span class="break-words">'.e($registration->registration_reason).'</span>'
                            .'</div>';
                    }

                    if ($blocks === []) {
                        return '<span class="text-xs text-slate-400 italic">-</span>';
                    }

                    return '<div class="space-y-1.5">'.implode('', $blocks).'</div>';
                })
                ->addColumn('status_badge', function (ExtracurricularStudent $registration): string {
                    return match ($registration->registration_status) {
                        'accepted' => '<span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">Diterima</span>',
                        'rejected' => '<span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-rose-100 text-rose-800">Ditolak</span>',
                        'exit_request' => '<span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-orange-100 text-orange-800">Mengajukan Keluar</span>',
                        default => '<span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-amber-100 text-amber-800">Menunggu</span>',
                    };
                })
                ->addColumn('action', function (ExtracurricularStudent $registration): string {
                    $buttons = '';

                    if ($registration->registration_status !== 'accepted') {
                        $buttons .= '<form action="'.route('admin.registrations.approve', $registration->id).'" method="POST" class="inline">'
                            .csrf_field().method_field('PATCH')
                            .'<button type="submit" class="px-3 py-1.5 text-xs font-semibold rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 transition-colors">Setujui</button>'
                            .'</form>';
                    }

                    if ($registration->registration_status !== 'rejected') {
                        $buttons .= '<form action="'.route('admin.registrations.reject', $registration->id).'" method="POST" class="inline">'
                            .csrf_field().method_field('PATCH')
                            .'<button type="submit" class="px-3 py-1.5 text-xs font-semibold rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 transition-colors">Tolak</button>'
                            .'</form>';
                    }

                    return '<div class="flex items-center justify-center space-x-2">'.$buttons.'</div>';
                })
                ->rawColumns(['student_data', 'extracurricular_data', 'reason_data', 'status_badge', 'action'])
                ->filter(function ($query) use ($request): void {
                    $search = $request->input('search.value');

                    if (blank($search)) {
                        return;
                    }

                    $query->where(function ($q) use ($search): void {
                        $q->where('registration_reason', 'like', "%{$search}%")
                            ->orWhere('exit_reason', 'like', "%{$search}%")
                            ->orWhereHas('student', function ($sq) use ($search): void {
                                $sq->where('full_name', 'like', "%{$search}%")
                                    ->orWhere('nis', 'like', "%{$search}%")
                                    ->orWhere('grade_class', 'like', "%{$search}%")
                                    ->orWhereHas('user', fn ($uq) => $uq->where('email', 'like', "%{$search}%"));
                            })->orWhereHas('extracurricular', fn ($eq) => $eq->where('name', 'like', "%{$search}%"));
                    });
                })
                ->orderColumn('full_name', function ($query, $order): void {
                    $direction = strtolower($order) === 'desc' ? 'desc' : 'asc';
                    $query->orderBy(
                        Student::select('full_name')
                            ->whereColumn('students.id', 'extracurricular_student.student_id')
                            ->limit(1),
                        $direction
                    );
                })
                ->toJson();
        }

        $status = in_array($request->get('status'), ['pending', 'accepted', 'rejected', 'exit_request'], true)
            ? $request->get('status')
            : null;

        // Hitung statistik ringkas untuk filter badge
        $counts = [
            'all' => ExtracurricularStudent::count(),
            'pending' => ExtracurricularStudent::where('registration_status', 'pending')->count(),
            'accepted' => ExtracurricularStudent::where('registration_status', 'accepted')->count(),
            'rejected' => ExtracurricularStudent::where('registration_status', 'rejected')->count(),
            'exit_request' => ExtracurricularStudent::where('registration_status', 'exit_request')->count(),
        ];

        $extracurriculars = Extracurricular::orderBy('name')->get(['id', 'name']);

        return view('admin.registrations.index', compact('status', 'counts', 'extracurriculars'));
    }

    /**
     * Setujui pendaftaran siswa (status: accepted) atau setujui pengajuan keluar.
     */
    public function approve(ExtracurricularStudent $registration): RedirectResponse
    {
        $registration->loadMissing(['student', 'extracurricular']);
        $studentName = $registration->student->full_name ?? '';
        $ekskulName = $registration->extracurricular->name ?? '';

        if ($registration->registration_status === 'exit_request') {
            $registration->delete();

            return back()->with('success', 'Pengajuan keluar '.$studentName.' dari ekstrakurikuler '.$ekskulName.' disetujui. Siswa telah keluar.');
        }

        $registration->update([
            'registration_status' => 'accepted',
        ]);

        return back()->with('success', 'Pendaftaran '.$studentName.' di ekstrakurikuler '.$ekskulName.' berhasil disetujui!');
    }

    /**
     * Tolak pendaftaran siswa (status: rejected) atau tolak pengajuan keluar.
     */
    public function reject(ExtracurricularStudent $registration): RedirectResponse
    {
        $registration->loadMissing(['student', 'extracurricular']);
        $studentName = $registration->student->full_name ?? '';

        if ($registration->registration_status === 'exit_request') {
            $registration->update([
                'registration_status' => 'accepted',
                'exit_reason' => null,
            ]);

            return back()->with('success', 'Pengajuan keluar '.$studentName.' ditolak. Siswa tetap aktif di ekstrakurikuler.');
        }

        $registration->update([
            'registration_status' => 'rejected',
        ]);

        return back()->with('success', 'Pendaftaran '.$studentName.' telah ditolak.');
    }
}
