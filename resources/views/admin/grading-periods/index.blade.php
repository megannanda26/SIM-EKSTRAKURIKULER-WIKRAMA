@extends('layouts.app')

@section('content')
<div class="min-h-[90vh] max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="mb-6">
        <a href="{{ route('admin.grades.index') }}" class="text-sm font-medium text-slate-500 hover:text-indigo-600 inline-flex items-center mb-2">
            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            Kembali ke Penilaian
        </a>
        <h1 class="text-2xl sm:text-3xl font-bold text-slate-900">Semester Penilaian</h1>
        <p class="text-sm text-slate-600 mt-1">Tentukan semester dan tahun ajaran yang sedang aktif untuk penilaian siswa.</p>
    </div>

    @if (session('success'))
        <div class="mb-6 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-sm text-emerald-800">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="mb-6 p-4 rounded-xl bg-rose-50 border border-rose-200 text-sm text-rose-800">{{ session('error') }}</div>
    @endif

    {{-- Form Tambah Periode --}}
    <form action="{{ route('admin.grading-periods.store') }}" method="POST"
        class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 mb-6 flex flex-col sm:flex-row items-stretch sm:items-end gap-3">
        @csrf
        <div class="flex-1">
            <label for="academic_year" class="block text-sm font-semibold text-slate-700 mb-1">Tahun Ajaran</label>
            <input type="text" name="academic_year" id="academic_year" value="{{ old('academic_year') }}" placeholder="2026/2027" required
                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 @error('academic_year') border-rose-500 @enderror">
            @error('academic_year')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>
        <div>
            <label for="semester" class="block text-sm font-semibold text-slate-700 mb-1">Semester</label>
            <select name="semester" id="semester" required
                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 cursor-pointer">
                @foreach (\App\Models\GradingPeriod::SEMESTER_OPTIONS as $option)
                    <option value="{{ $option }}" @selected(old('semester') === $option)>{{ $option }}</option>
                @endforeach
            </select>
            @error('semester')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>
        <button type="submit"
            class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold shadow-sm transition-colors cursor-pointer">
            Tambah
        </button>
    </form>

    {{-- Daftar Periode --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <table class="w-full text-left text-sm text-slate-700">
            <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase font-semibold text-slate-500">
                <tr>
                    <th class="px-6 py-4">Periode</th>
                    <th class="px-6 py-4">Status</th>
                    <th class="px-6 py-4">Nilai Tersimpan</th>
                    <th class="px-6 py-4 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($periods as $period)
                    <tr>
                        <td class="px-6 py-4 font-bold text-slate-900">{{ $period->label() }}</td>
                        <td class="px-6 py-4">
                            @if ($period->is_active)
                                <span class="px-2.5 py-1 text-xs font-bold rounded-full bg-emerald-100 text-emerald-800">Aktif</span>
                            @else
                                <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-slate-100 text-slate-600">Tidak aktif</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-xs text-slate-500">{{ $period->grades_count }} nilai</td>
                        <td class="px-6 py-4">
                            <div class="flex items-center justify-end gap-2">
                                @unless ($period->is_active)
                                    <form action="{{ route('admin.grading-periods.activate', $period) }}" method="POST">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="px-3 py-1.5 text-xs font-semibold rounded-lg bg-indigo-50 text-indigo-700 border border-indigo-200 hover:bg-indigo-100 cursor-pointer">
                                            Jadikan Aktif
                                        </button>
                                    </form>
                                @endunless
                                <form action="{{ route('admin.grading-periods.destroy', $period) }}" method="POST"
                                    data-confirm="Hapus {{ $period->label() }} beserta {{ $period->grades_count }} nilai di dalamnya? Tindakan ini tidak dapat dibatalkan."
                                    data-confirm-title="Hapus Periode?"
                                    data-confirm-button="Ya, Hapus"
                                    data-confirm-variant="danger">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-3 py-1.5 text-xs font-semibold rounded-lg bg-rose-50 text-rose-700 border border-rose-200 hover:bg-rose-100 cursor-pointer">
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-6 py-10 text-center text-slate-400">Belum ada periode penilaian.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
