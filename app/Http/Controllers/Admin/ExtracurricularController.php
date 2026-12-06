<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Extracurricular;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

class ExtracurricularController extends Controller
{
    /**
     * Tampilkan daftar seluruh ekstrakurikuler (HTML & server-side DataTables JSON).
     */
    public function index(Request $request): View|JsonResponse
    {
        if ($request->ajax() || $request->wantsJson()) {
            $query = Extracurricular::query()
                ->with('instructor')
                ->withCount([
                    'students' => fn ($q) => $q->where('extracurricular_student.registration_status', 'accepted'),
                ]);

            if ($request->filled('category')) {
                $query->where('category', $request->input('category'));
            }

            if ($request->filled('sub_category')) {
                $query->where('sub_category', $request->input('sub_category'));
            }

            if ($request->filled('schedule')) {
                $query->where('schedule', $request->input('schedule'));
            }

            if ($request->filled('instructor_id')) {
                $query->where('user_id', (int) $request->input('instructor_id'));
            }

            return DataTables::eloquent($query)
                ->addIndexColumn()
                ->addColumn('name_with_description', function (Extracurricular $extracurricular): string {
                    return '<div class="font-bold text-slate-900">'.e($extracurricular->name).'</div>'
                        .'<div class="text-xs text-slate-500 line-clamp-1 mt-0.5">'.e($extracurricular->description ?? '-').'</div>';
                })
                ->addColumn('category_badge', function (Extracurricular $extracurricular): string {
                    if (! $extracurricular->category) {
                        return '<span class="text-xs text-slate-400 italic">-</span>';
                    }

                    $subBadge = $extracurricular->sub_category
                        ? '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium bg-slate-100 text-slate-600 border border-slate-200 whitespace-nowrap">'.e($extracurricular->sub_category).'</span>'
                        : '';

                    return '<div class="flex flex-wrap items-center gap-1.5">'
                        .'<span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-blue-50 text-blue-800 border border-blue-100 whitespace-nowrap">'.e($extracurricular->category).'</span>'
                        .$subBadge
                        .'</div>';
                })
                ->addColumn('instructor_badge', function (Extracurricular $extracurricular): string {
                    if ($extracurricular->instructor) {
                        return '<span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-indigo-50 text-indigo-700">'
                            .e($extracurricular->instructor->name)
                            .'</span>';
                    }

                    return '<span class="text-xs text-slate-400 italic">Belum ditentukan</span>';
                })
                ->addColumn('students_total', function (Extracurricular $extracurricular): string {
                    return '<span class="inline-flex items-center justify-center px-2.5 py-1 text-xs font-bold rounded-full bg-slate-100 text-slate-700">'
                        .(int) $extracurricular->students_count.' Siswa'
                        .'</span>';
                })
                ->addColumn('action', function (Extracurricular $extracurricular): string {
                    $confirmMsg = e('Apakah Anda yakin ingin menghapus ekskul '.$extracurricular->name.'?');

                    $btnEdit = '<a href="'.route('admin.extracurriculars.edit', $extracurricular->id).'" '
                        .'class="px-3 py-1.5 text-xs font-medium rounded-lg text-indigo-600 hover:text-indigo-800 bg-indigo-50 hover:bg-indigo-100 transition-colors">Edit</a>';

                    $btnDelete = '<form action="'.route('admin.extracurriculars.destroy', $extracurricular->id).'" method="POST" '
                        .'data-confirm="'.$confirmMsg.'" data-confirm-title="Hapus Ekstrakurikuler?" data-confirm-button="Ya, Hapus" data-confirm-variant="danger" class="inline">'
                        .csrf_field().method_field('DELETE')
                        .'<button type="submit" class="px-3 py-1.5 text-xs font-medium rounded-lg text-rose-600 hover:text-rose-800 bg-rose-50 hover:bg-rose-100 transition-colors cursor-pointer">Hapus</button>'
                        .'</form>';

                    return '<div class="flex items-center justify-center space-x-2">'.$btnEdit.$btnDelete.'</div>';
                })
                ->rawColumns(['name_with_description', 'category_badge', 'instructor_badge', 'students_total', 'action'])
                ->filter(function ($query) use ($request): void {
                    $search = $request->input('search.value');

                    if (blank($search)) {
                        return;
                    }

                    $query->where(function ($q) use ($search): void {
                        $q->where('name', 'like', "%{$search}%")
                            ->orWhere('description', 'like', "%{$search}%")
                            ->orWhere('category', 'like', "%{$search}%")
                            ->orWhere('sub_category', 'like', "%{$search}%")
                            ->orWhere('schedule', 'like', "%{$search}%")
                            ->orWhereHas('instructor', fn ($iq) => $iq->where('name', 'like', "%{$search}%"));
                    });
                })
                ->toJson();
        }

        $categories = Extracurricular::CATEGORY_OPTIONS;

        $subCategories = Extracurricular::query()
            ->whereNotNull('sub_category')
            ->where('sub_category', '!=', '')
            ->distinct()
            ->orderBy('sub_category')
            ->pluck('sub_category');

        $schedules = Extracurricular::query()
            ->whereNotNull('schedule')
            ->where('schedule', '!=', '')
            ->distinct()
            ->orderBy('schedule')
            ->pluck('schedule');

        $instructors = User::where('role', 'instructor')
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('admin.extracurriculars.index', compact('categories', 'subCategories', 'schedules', 'instructors'));
    }

    /**
     * Tampilkan form penambahan ekstrakurikuler baru.
     */
    public function create(): View
    {
        $instructors = User::where('role', 'instructor')
            ->orderBy('name')
            ->get();

        return view('admin.extracurriculars.create', compact('instructors'));
    }

    /**
     * Simpan data ekstrakurikuler baru ke database.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateExtracurricular($request);

        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')->store('extracurriculars', 'public');
        }

        $extracurricular = Extracurricular::create($validated);

        if ($extracurricular->isPramuka()) {
            $this->enrollAllGradeTenStudents();
        }

        return redirect()->route('admin.extracurriculars.index')
            ->with('success', 'Ekstrakurikuler '.$validated['name'].' berhasil ditambahkan!');
    }

    /**
     * Tampilkan form untuk mengedit data ekstrakurikuler.
     */
    public function edit(Extracurricular $extracurricular): View
    {
        $instructors = User::where('role', 'instructor')
            ->orderBy('name')
            ->get();

        return view('admin.extracurriculars.edit', compact('extracurricular', 'instructors'));
    }

    /**
     * Perbarui data ekstrakurikuler di database.
     */
    public function update(Request $request, Extracurricular $extracurricular): RedirectResponse
    {
        $validated = $this->validateExtracurricular($request, $extracurricular->id);

        $oldImage = $extracurricular->image;
        $imageReplaced = false;

        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')->store('extracurriculars', 'public');
            $imageReplaced = true;
        } elseif ($request->boolean('remove_image')) {
            $validated['image'] = null;
            $imageReplaced = true;
        }

        try {
            $extracurricular->update($validated);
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

        if ($extracurricular->isPramuka()) {
            $this->enrollAllGradeTenStudents();
        }

        return redirect()->route('admin.extracurriculars.index')
            ->with('success', 'Data ekstrakurikuler berhasil diperbarui!');
    }

    /**
     * Validasi input pembuatan atau pembaruan data ekstrakurikuler.
     *
     * @return array<string, mixed>
     */
    private function validateExtracurricular(Request $request, ?int $ignoreId = null): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('extracurriculars', 'name')->ignore($ignoreId)],
            'category' => ['required', 'string', Rule::in(Extracurricular::CATEGORY_OPTIONS)],
            'sub_category' => ['nullable', 'string', Rule::in(Extracurricular::SUB_CATEGORY_OPTIONS)],
            'schedule' => ['required', 'string', 'max:255'],
            'user_id' => ['nullable', 'exists:users,id'],
            'description' => ['nullable', 'string'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'name.required' => 'Nama ekstrakurikuler wajib diisi.',
            'name.unique' => 'Nama ekstrakurikuler ini sudah digunakan.',
            'category.required' => 'Kategori ekstrakurikuler wajib dipilih.',
            'category.in' => 'Kategori ekstrakurikuler yang dipilih tidak valid.',
            'sub_category.in' => 'Sub-kategori ekstrakurikuler yang dipilih tidak valid.',
            'schedule.required' => 'Jadwal rutin kegiatan wajib diisi.',
            'user_id.exists' => 'Pembina yang dipilih tidak valid.',
            'image.image' => 'File harus berupa gambar.',
            'image.mimes' => 'Format gambar harus JPG, JPEG, PNG, atau WEBP.',
            'image.max' => 'Ukuran gambar maksimal 2 MB.',
        ]);

        if (empty($validated['sub_category'])) {
            $validated['sub_category'] = null;
        }

        return $validated;
    }

    /**
     * Hapus data ekstrakurikuler.
     */
    public function destroy(Extracurricular $extracurricular): RedirectResponse
    {
        $name = $extracurricular->name;

        if ($extracurricular->image) {
            Storage::disk('public')->delete($extracurricular->image);
        }

        $extracurricular->delete();

        return redirect()->route('admin.extracurriculars.index')
            ->with('success', 'Ekstrakurikuler '.$name.' berhasil dihapus.');
    }

    /**
     * Daftarkan otomatis seluruh siswa kelas X ke ekskul wajib Pramuka.
     */
    private function enrollAllGradeTenStudents(): void
    {
        Student::query()->each(function (Student $student): void {
            $student->enrollMandatoryPramuka();
        });
    }
}
