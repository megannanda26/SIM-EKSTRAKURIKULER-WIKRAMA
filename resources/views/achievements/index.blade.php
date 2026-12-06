@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    {{-- Hero Title --}}
    <div class="text-center max-w-3xl mx-auto mb-12">
        <span class="inline-block px-3 py-1 text-xs font-semibold uppercase tracking-wider text-amber-700 bg-amber-100 rounded-full mb-3">
            Hall of Fame
        </span>
        <h1 class="text-3xl sm:text-4xl font-extrabold text-slate-900 tracking-tight">
            Prestasi & Kejuaraan <span class="text-indigo-600">Ekstrakurikuler</span>
        </h1>
        <p class="mt-3 text-base text-slate-600">
            Apresiasi dan dokumentasi prestasi siswa-siswi berprestasi yang mengharumkan nama sekolah di berbagai ajang kejuaraan.
        </p>
    </div>

    {{-- Grid Kartu Prestasi --}}
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        @forelse ($achievements as $item)
            <div role="button" tabindex="0"
                data-achievement-card
                data-achievement='@json($item->toModalPayload())'
                class="relative bg-white rounded-2xl border border-slate-200 p-6 shadow-sm hover:shadow-md hover:border-indigo-300 hover:-translate-y-0.5 transition-all flex flex-col justify-between overflow-hidden cursor-pointer group focus:outline-none focus:ring-2 focus:ring-indigo-500">
                {{-- Background Image dengan gradasi fade halus di bagian atas --}}
                @if ($item->image)
                    <div class="absolute inset-x-0 top-0 h-44 pointer-events-none overflow-hidden z-0">
                        <img src="{{ Storage::url($item->image) }}" alt="{{ $item->event_name }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                        <div class="absolute inset-0 bg-gradient-to-b from-transparent via-white/70 to-white"></div>
                    </div>
                @endif

                {{-- Konten Utama Card --}}
                <div class="relative z-10 flex flex-col justify-between h-full">
                    <div>
                        {{-- Badges & Date --}}
                        <div class="flex items-start justify-between gap-2 mb-4">
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-amber-50/95 text-amber-800 border border-amber-200 shadow-sm backdrop-blur-sm">
                                 {{ $item->rank }}
                            </span>
                            <span class="text-xs text-slate-400 font-medium whitespace-nowrap">
                                {{ $item->achieved_date ? $item->achieved_date->format('d M Y') : '' }}
                            </span>
                        </div>

                        {{-- Nama Lomba --}}
                        <h3 class="text-lg font-bold text-slate-900 group-hover:text-indigo-700 transition-colors line-clamp-2">
                            {{ $item->event_name }}
                        </h3>

                        {{-- Ekskul & Tingkat --}}
                        <div class="flex flex-wrap gap-2 mt-3">
                            <span class="px-2.5 py-0.5 rounded-md text-xs font-semibold bg-indigo-50 text-indigo-700">
                                {{ $item->extracurricular->name ?? '-' }}
                            </span>
                            <span class="px-2.5 py-0.5 rounded-md text-xs font-medium bg-slate-100 text-slate-700">
                                Tingkat {{ $item->level }}
                            </span>
                        </div>

                        {{-- Deskripsi --}}
                        <p class="text-xs text-slate-500 mt-4 line-clamp-3">
                            {{ $item->description ?? 'Prestasi diraih melalui dedikasi dan kerja keras seluruh anggota tim ekstrakurikuler.' }}
                        </p>
                    </div>

                    <div class="mt-5 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                        <span class="font-medium text-slate-500">
                            {{ $item->students->count() }} Siswa 
                        </span>
                        <span class="font-bold text-indigo-600 group-hover:translate-x-0.5 transition-transform">
                            Lihat Detail &rarr;
                        </span>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-full py-16 text-center text-slate-400 bg-white rounded-2xl border border-slate-200">
                <div class="text-4xl mb-3">🏅</div>
                <h3 class="text-base font-bold text-slate-700">Belum Ada Catatan Prestasi</h3>
                <p class="text-xs text-slate-400 mt-1">Daftar kejuaraan yang diraih akan ditampilkan di sini.</p>
            </div>
        @endforelse
    </div>

    @if ($achievements->hasPages())
        <div class="mt-8">
            {{ $achievements->links() }}
        </div>
    @endif
</div>

<x-achievement-detail-modal />
@endsection
