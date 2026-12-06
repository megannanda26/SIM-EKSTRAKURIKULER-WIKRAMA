<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Achievement;
use App\Models\Extracurricular;
use App\Models\Student;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

class AchievementController extends Controller
{
    /**
     * Tampilkan daftar seluruh prestasi yang diraih ekskul (HTML & server-side DataTables JSON).
     */
    public function index(Request $request): View|JsonResponse
    {
        if ($request->ajax() || $request->wantsJson()) {
            $query = Achievement::query()
                ->with('extracurricular')
                ->withCount('students');

            if ($request->filled('extracurricular_id')) {
                $query->where('extracurricular_id', (int) $request->input('extracurricular_id'));
            }

            if ($request->filled('level')) {
                $query->where('level', $request->input('level'));
            }

            if ($request->filled('rank')) {
                $query->where('rank', $request->input('rank'));
            }

            return DataTables::eloquent($query)
                ->addIndexColumn()
                ->addColumn('achieved_date_formatted', fn (Achievement $achievement): string => $achievement->achieved_date ? $achievement->achieved_date->format('d M Y') : '-')
                ->addColumn('extracurricular_badge', function (Achievement $achievement): string {
                    if ($achievement->extracurricular) {
                        return '<span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-indigo-50 text-indigo-700">'
                            .e($achievement->extracurricular->name)
                            .'</span>';
                    }

                    return '<span class="text-xs text-slate-400 italic">-</span>';
                })
                ->addColumn('event_with_description', function (Achievement $achievement): string {
                    $studentsBadge = $achievement->students_count > 0
                        ? '<div class="mt-1"><span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium bg-emerald-50 text-emerald-700 border border-emerald-200/80"> '.(int) $achievement->students_count.' Siswa</span></div>'
                        : '';

                    return '<div class="font-bold text-slate-900">'.e($achievement->event_name).'</div>'
                        .'<div class="text-xs text-slate-500 line-clamp-1 mt-0.5">'.e($achievement->description ?? '-').'</div>'
                        .$studentsBadge;
                })
                ->addColumn('level_badge', function (Achievement $achievement): string {
                    return '<span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-slate-100 text-slate-700">'
                        .e($achievement->level)
                        .'</span>';
                })
                ->addColumn('rank_badge', function (Achievement $achievement): string {
                    return '<span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-800 border border-amber-200 whitespace-nowrap">'
                        .e($achievement->rank)
                        .'</span>';
                })
                ->addColumn('action', function (Achievement $achievement): string {
                    $confirmMsg = e('Apakah Anda yakin ingin menghapus data prestasi '.$achievement->event_name.'?');

                    $btnEdit = '<a href="'.route('admin.achievements.edit', $achievement->id).'" '
                        .'class="px-2.5 py-1.5 text-xs font-medium rounded-lg text-indigo-600 hover:text-indigo-800 bg-indigo-50 hover:bg-indigo-100 transition-colors">Edit</a>';

                    $btnDelete = '<form action="'.route('admin.achievements.destroy', $achievement->id).'" method="POST" '
                        .'data-confirm="'.$confirmMsg.'" data-confirm-title="Hapus Data Prestasi?" data-confirm-button="Ya, Hapus" data-confirm-variant="danger" class="inline">'
                        .csrf_field().method_field('DELETE')
                        .'<button type="submit" class="px-2.5 py-1.5 text-xs font-medium rounded-lg text-rose-600 hover:text-rose-800 bg-rose-50 hover:bg-rose-100 transition-colors cursor-pointer">Hapus</button>'
                        .'</form>';

                    return '<div class="flex items-center justify-center space-x-2">'.$btnEdit.$btnDelete.'</div>';
                })
                ->rawColumns(['extracurricular_badge', 'event_with_description', 'level_badge', 'rank_badge', 'action'])
                ->filter(function ($query) use ($request): void {
                    $search = $request->input('search.value');

                    if (blank($search)) {
                        return;
                    }

                    $query->where(function ($q) use ($search): void {
                        $q->where('event_name', 'like', "%{$search}%")
                            ->orWhere('description', 'like', "%{$search}%")
                            ->orWhere('level', 'like', "%{$search}%")
                            ->orWhere('rank', 'like', "%{$search}%")
                            ->orWhereHas('extracurricular', fn ($eq) => $eq->where('name', 'like', "%{$search}%"));
                    });
                })
                ->toJson();
        }

        $extracurriculars = Extracurricular::orderBy('name')->get(['id', 'name']);

        $levels = Achievement::query()
            ->whereNotNull('level')
            ->where('level', '!=', '')
            ->distinct()
            ->orderBy('level')
            ->pluck('level');

        $ranks = Achievement::query()
            ->whereNotNull('rank')
            ->where('rank', '!=', '')
            ->distinct()
            ->orderBy('rank')
            ->pluck('rank');

        return view('admin.achievements.index', compact('extracurriculars', 'levels', 'ranks'));
    }

    /**
     * Tampilkan form penambahan prestasi baru.
     */
    public function create(): View
    {
        $extracurriculars = Extracurricular::orderBy('name')->get();
        $students = Student::orderBy('full_name')->get(['id', 'nis', 'full_name', 'grade_class']);

        return view('admin.achievements.create', compact('extracurriculars', 'students'));
    }

    /**
     * Simpan data prestasi baru ke database.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'extracurricular_id' => ['required', 'exists:extracurriculars,id'],
            'event_name' => ['required', 'string', 'max:255'],
            'level' => ['required', 'in:Sekolah,Kecamatan,Kota/Kabupaten,Provinsi,Nasional,Internasional'],
            'rank' => ['required', 'string', 'max:100'],
            'achieved_date' => ['required', 'date'],
            'description' => ['nullable', 'string'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'student_ids' => ['nullable', 'array'],
            'student_ids.*' => ['integer', 'exists:students,id'],
        ], [
            'extracurricular_id.required' => 'Pilih salah satu ekstrakurikuler.',
            'event_name.required' => 'Nama kejuaraan/lomba wajib diisi.',
            'level.required' => 'Tingkat perlombaan wajib dipilih.',
            'rank.required' => 'Peringkat/capaian juara wajib diisi.',
            'achieved_date.required' => 'Tanggal diraih wajib diisi.',
            'image.image' => 'File harus berupa gambar.',
            'image.mimes' => 'Format gambar harus JPG, JPEG, PNG, atau WEBP.',
            'image.max' => 'Ukuran gambar maksimal 2 MB.',
            'student_ids.*.exists' => 'Salah satu siswa yang dipilih tidak valid.',
        ]);

        $studentIds = $validated['student_ids'] ?? [];
        unset($validated['student_ids']);

        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')->store('achievements', 'public');
        }

        $achievement = Achievement::create($validated);
        $achievement->students()->sync($studentIds);

        return redirect()->route('admin.achievements.index')
            ->with('success', 'Prestasi '.$validated['event_name'].' berhasil ditambahkan!');
    }

    /**
     * Tampilkan form edit prestasi.
     */
    public function edit(Achievement $achievement): View
    {
        $achievement->load('students:id');
        $extracurriculars = Extracurricular::orderBy('name')->get();
        $students = Student::orderBy('full_name')->get(['id', 'nis', 'full_name', 'grade_class']);

        return view('admin.achievements.edit', compact('achievement', 'extracurriculars', 'students'));
    }

    /**
     * Perbarui data prestasi di database.
     */
    public function update(Request $request, Achievement $achievement): RedirectResponse
    {
        $validated = $request->validate([
            'extracurricular_id' => ['required', 'exists:extracurriculars,id'],
            'event_name' => ['required', 'string', 'max:255'],
            'level' => ['required', 'in:Sekolah,Kecamatan,Kota/Kabupaten,Provinsi,Nasional,Internasional'],
            'rank' => ['required', 'string', 'max:100'],
            'achieved_date' => ['required', 'date'],
            'description' => ['nullable', 'string'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'student_ids' => ['nullable', 'array'],
            'student_ids.*' => ['integer', 'exists:students,id'],
        ], [
            'event_name.required' => 'Nama kejuaraan wajib diisi.',
            'rank.required' => 'Peringkat juara wajib diisi.',
            'achieved_date.required' => 'Tanggal diraih wajib diisi.',
            'image.image' => 'File harus berupa gambar.',
            'image.mimes' => 'Format gambar harus JPG, JPEG, PNG, atau WEBP.',
            'image.max' => 'Ukuran gambar maksimal 2 MB.',
            'student_ids.*.exists' => 'Salah satu siswa yang dipilih tidak valid.',
        ]);

        $studentIds = $validated['student_ids'] ?? [];
        unset($validated['student_ids']);

        $oldImage = $achievement->image;
        $imageReplaced = false;

        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')->store('achievements', 'public');
            $imageReplaced = true;
        } elseif ($request->boolean('remove_image')) {
            $validated['image'] = null;
            $imageReplaced = true;
        }

        try {
            $achievement->update($validated);
            $achievement->students()->sync($studentIds);
        } catch (\Throwable $exception) {
            // Update gagal: buang file baru agar tidak menjadi file yatim.
            if ($imageReplaced && ! empty($validated['image'])) {
                Storage::disk('public')->delete($validated['image']);
            }

            throw $exception;
        }

        // Hapus gambar lama hanya setelah data berhasil diperbarui.
        if ($imageReplaced && $oldImage) {
            Storage::disk('public')->delete($oldImage);
        }

        return redirect()->route('admin.achievements.index')
            ->with('success', 'Data prestasi berhasil diperbarui!');
    }

    /**
     * Hapus data prestasi.
     */
    public function destroy(Achievement $achievement): RedirectResponse
    {
        $eventName = $achievement->event_name;

        if ($achievement->image) {
            Storage::disk('public')->delete($achievement->image);
        }

        $achievement->delete();

        return redirect()->route('admin.achievements.index')
            ->with('success', 'Prestasi '.$eventName.' berhasil dihapus.');
    }
}
