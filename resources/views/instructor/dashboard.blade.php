@extends('layouts.app')

@section('content')
<div class="  min-h-[90vh] min-h-screen max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 mb-8">
        <div>
            <h1 class="text-2xl sm:text-3xl font-bold text-slate-900">Dashboard Pembina</h1>
            <p class="text-sm text-slate-600 mt-1">Selamat datang, {{ $user->name }}. Kelola kegiatan dan absensi ekskul binaan Anda.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('instructor.grades.index') }}"
                class="inline-flex items-center px-4 py-2.5 bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 text-sm font-semibold rounded-xl shadow-xs transition-colors">
                Penilaian Siswa
            </a>
            <a href="{{ route('instructor.activities.index') }}"
                class="inline-flex items-center px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-xl shadow-sm transition-colors">
                Kelola Kegiatan & Presensi
            </a>
        </div>
    </div>

    {{-- Daftar Ekskul yang Dibina --}}
    <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm mb-8">
        <h2 class="text-lg font-bold text-slate-800 mb-4">Ekstrakurikuler yang Anda Bina</h2>

        @if ($extracurriculars->isEmpty())
            <div class="text-center py-8 text-slate-500">
                <svg class="mx-auto h-12 w-12 text-slate-400 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <p class="text-sm">Belum ada ekstrakurikuler yang ditugaskan kepada Anda oleh Administrator.</p>
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach ($extracurriculars as $ekskul)
                    <div class="p-5 rounded-2xl border border-slate-200 bg-slate-50 hover:bg-white hover:shadow-md transition-all flex flex-col justify-between">
                        <div>
                            <div class="flex justify-between items-start">
                                <h3 class="font-bold text-lg text-indigo-700">{{ $ekskul->name }}</h3>
                            </div>
                            <p class="text-xs text-slate-500 mt-1">Jadwal: {{ $ekskul->schedule }}</p>
                            <p class="text-sm text-slate-600 mt-2 line-clamp-2">{{ $ekskul->description ?? 'Tidak ada deskripsi.' }}</p>
                        </div>

                        <div class="mt-5 pt-4 border-t border-slate-200 flex items-center justify-between gap-2">
                            <span class="text-xs text-slate-500">{{ $ekskul->activities_count }} Pertemuan</span>
                            <div class="flex items-center gap-3">
                                <a href="{{ route('instructor.grades.index', ['extracurricular_id' => $ekskul->id]) }}"
                                    class="text-xs font-semibold text-emerald-700 hover:text-emerald-900">
                                    Input Nilai
                                </a>
                                <a href="{{ route('instructor.activities.create') }}"
                                    class="text-xs font-semibold text-indigo-600 hover:text-indigo-800">
                                    + Buat Pertemuan &rarr;
                                </a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection
