@extends('layouts.app')

@section('content')
<div class="min-h-[90vh] max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    {{-- Header --}}
    <div class="mb-6 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl sm:text-3xl font-bold text-slate-900">Penilaian Akhir Semester</h1>
            <p class="text-sm text-slate-600 mt-1">
                Input satu nilai akhir per siswa untuk setiap ekstrakurikuler pada semester terpilih.
            </p>
        </div>

        @if ($isAdmin)
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('admin.grading-periods.index') }}"
                    class="px-3.5 py-2 text-xs font-semibold rounded-xl bg-white text-slate-700 border border-slate-300 hover:bg-slate-50 transition-colors">
                    Kelola Semester
                </a>
                @if ($period)
                    <a href="{{ route('admin.grades.export', ['grading_period_id' => $period->id, 'extracurricular_id' => $extracurricular?->id]) }}"
                        class="px-3.5 py-2 text-xs font-semibold rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100 transition-colors">
                        Ekspor Ekskul Ini
                    </a>
                    <a href="{{ route('admin.grades.export', ['grading_period_id' => $period->id]) }}"
                        class="px-3.5 py-2 text-xs font-semibold rounded-xl bg-blue-50 text-blue-900 border border-blue-200 hover:bg-blue-100 transition-colors">
                        Ekspor Semua Ekskul
                    </a>
                    <form action="{{ route('admin.grades.lock') }}" method="POST"
                        data-confirm="Kunci nilai seluruh ekskul pada {{ $period->label() }}? Pembina tidak dapat mengubah nilai setelah dikunci."
                        data-confirm-title="Kunci Semua Nilai?"
                        data-confirm-button="Ya, Kunci Semua">
                        @csrf
                        <input type="hidden" name="grading_period_id" value="{{ $period->id }}">
                        <button type="submit"
                            class="px-3.5 py-2 text-xs font-semibold rounded-xl bg-amber-50 text-amber-800 border border-amber-200 hover:bg-amber-100 transition-colors cursor-pointer">
                            Kunci Semua Ekskul
                        </button>
                    </form>
                @endif
            </div>
        @endif
    </div>

    @if (session('success'))
        <div class="mb-6 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-sm text-emerald-800">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="mb-6 p-4 rounded-xl bg-rose-50 border border-rose-200 text-sm text-rose-800">{{ session('error') }}</div>
    @endif
    @if ($errors->any())
        <div class="mb-6 p-4 rounded-xl bg-rose-50 border border-rose-200 text-sm text-rose-800">
            <ul class="list-disc list-inside space-y-0.5">
                @foreach ($errors->unique() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($periods->isEmpty())
        <div class="py-12 text-center bg-white rounded-2xl border border-slate-200 text-slate-500">
            <p class="text-sm font-medium text-slate-700">Belum ada periode penilaian.</p>
            <p class="text-xs text-slate-400 mt-1">
                @if ($isAdmin)
                    <a href="{{ route('admin.grading-periods.index') }}" class="font-semibold text-indigo-600 hover:underline">Tambahkan semester</a> terlebih dahulu.
                @else
                    Hubungi admin untuk menambahkan semester penilaian.
                @endif
            </p>
        </div>
    @elseif ($extracurriculars->isEmpty())
        <div class="py-12 text-center bg-white rounded-2xl border border-slate-200 text-slate-500">
            <p class="text-sm font-medium text-slate-700">Belum ada ekstrakurikuler yang dapat dinilai.</p>
        </div>
    @else
        {{-- Pilih Periode & Ekstrakurikuler --}}
        <form method="GET" action="{{ route($routePrefix.'.grades.index') }}"
            class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 sm:p-5 mb-6 flex flex-col sm:flex-row flex-wrap items-stretch sm:items-end justify-between gap-3">
            <div class="flex flex-col sm:flex-row flex-wrap items-stretch sm:items-end gap-3">
                <div>
                    <label for="grading_period_id" class="block text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1">Semester</label>
                    <select name="grading_period_id" id="grading_period_id" onchange="this.form.submit()"
                        class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 bg-white text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 cursor-pointer">
                        @foreach ($periods as $option)
                            <option value="{{ $option->id }}" @selected($period?->id === $option->id)>
                                {{ $option->label() }}{{ $option->is_active ? ' (Aktif)' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="extracurricular_id" class="block text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1">Ekstrakurikuler</label>
                    <select name="extracurricular_id" id="extracurricular_id" onchange="this.form.submit()"
                        class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 bg-white text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 cursor-pointer">
                        @foreach ($extracurriculars as $option)
                            <option value="{{ $option->id }}" @selected($extracurricular?->id === $option->id)>{{ $option->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            @if ($period && $extracurricular && $isAdmin && ! $isLocked)
                <div>
                    <button type="submit" form="lock-single-ekskul-form"
                        class="px-3.5 py-2 text-xs font-semibold rounded-xl bg-amber-50 text-amber-800 border border-amber-200 hover:bg-amber-100 transition-colors cursor-pointer">
                        Kunci Nilai Ekskul Ini
                    </button>
                </div>
            @endif
        </form>

        @if ($period && $extracurricular && $isAdmin && ! $isLocked)
            <form id="lock-single-ekskul-form" action="{{ route('admin.grades.lock') }}" method="POST" class="hidden"
                data-confirm="Kunci nilai {{ $extracurricular->name }} pada {{ $period->label() }}? Pembina tidak dapat mengubah nilai setelah dikunci."
                data-confirm-title="Kunci Nilai Ekskul?"
                data-confirm-button="Ya, Kunci">
                @csrf
                <input type="hidden" name="grading_period_id" value="{{ $period->id }}">
                <input type="hidden" name="extracurricular_id" value="{{ $extracurricular->id }}">
            </form>
        @endif

        @if (! $period)
            <div class="py-10 text-center bg-white rounded-2xl border border-slate-200 text-sm text-slate-500">
                Belum ada semester aktif. Pilih semester pada filter di atas.
            </div>
        @elseif ($extracurricular)
            {{-- Banner Status Kunci --}}
            @if ($isLocked)
                <div class="mb-6 p-4 rounded-xl bg-amber-50 border border-amber-200 text-sm text-amber-900 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <span>
                        <strong>Nilai dikunci.</strong>
                        {{ $isAdmin ? 'Pembina tidak dapat mengubah nilai. Sebagai admin, Anda tetap dapat mengubah nilai atau membuka kunci.' : 'Anda tidak dapat mengubah nilai. Hubungi admin untuk membuka kunci.' }}
                    </span>
                    @if ($isAdmin)
                        <form action="{{ route('admin.grades.unlock') }}" method="POST"
                            data-confirm="Buka kunci nilai {{ $extracurricular->name }} pada {{ $period->label() }}?"
                            data-confirm-title="Buka Kunci Nilai?"
                            data-confirm-button="Ya, Buka Kunci">
                            @csrf
                            @method('DELETE')
                            <input type="hidden" name="grading_period_id" value="{{ $period->id }}">
                            <input type="hidden" name="extracurricular_id" value="{{ $extracurricular->id }}">
                            <button type="submit" class="px-3.5 py-2 text-xs font-semibold rounded-xl bg-white text-amber-800 border border-amber-300 hover:bg-amber-100 transition-colors cursor-pointer whitespace-nowrap">
                                Buka Kunci
                            </button>
                        </form>
                    @endif
                </div>
            @endif

            {{-- Filter & Pencarian Siswa --}}
            @if ($students->isNotEmpty())
                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 sm:p-5 mb-6">
                    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                        <div class="flex flex-col sm:flex-row flex-wrap items-stretch sm:items-center gap-2 flex-1">
                            <div class="relative flex-1 min-w-[200px] max-w-xs">
                                <input type="text" id="grade-filter-search"
                                    placeholder="Cari nama atau NIS siswa..."
                                    class="w-full pl-9 pr-3 py-2 text-xs rounded-xl border border-slate-300 bg-white text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                                <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z" />
                                </svg>
                            </div>

                            <select id="grade-filter-kelas"
                                class="px-3 py-2 text-xs rounded-xl border border-slate-300 bg-white text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 cursor-pointer">
                                <option value="">Semua Kelas</option>
                                @foreach ($gradeClasses as $gradeClass)
                                    <option value="{{ $gradeClass }}">{{ $gradeClass }}</option>
                                @endforeach
                            </select>

                            <select id="grade-filter-gender"
                                class="px-3 py-2 text-xs rounded-xl border border-slate-300 bg-white text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 cursor-pointer">
                                <option value="">Semua Gender</option>
                                <option value="L">Laki-laki (L)</option>
                                <option value="P">Perempuan (P)</option>
                            </select>

                            <select id="grade-filter-status"
                                class="px-3 py-2 text-xs rounded-xl border border-slate-300 bg-white text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 cursor-pointer">
                                <option value="">Semua Status Nilai</option>
                                <option value="graded">Sudah Dinilai</option>
                                <option value="ungraded">Belum Dinilai</option>
                                <option value="A">Predikat A</option>
                                <option value="B">Predikat B</option>
                                <option value="C">Predikat C</option>
                                <option value="D">Predikat D</option>
                            </select>

                            <button type="button" id="grade-filter-reset"
                                class="px-3 py-2 text-xs font-semibold rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 transition-colors whitespace-nowrap cursor-pointer">
                                Reset
                            </button>
                        </div>

                        <div class="text-xs text-slate-500 font-medium whitespace-nowrap">
                            Menampilkan <strong id="visible-grade-students-count" class="text-slate-900">{{ $students->count() }}</strong> dari <strong>{{ $students->count() }}</strong> siswa
                        </div>
                    </div>
                </div>
            @endif

            {{-- Tabel Nilai --}}
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">{{ $extracurricular->name }}</h2>
                        <p class="text-xs text-slate-500">
                            {{ $period->label() }} · {{ $students->count() }} siswa aktif · {{ $totalActivities }} kegiatan tercatat
                        </p>
                    </div>
                    <div class="text-[11px] text-slate-500">
                        Predikat: <strong>A</strong> ≥ 90 · <strong>B</strong> ≥ 80 · <strong>C</strong> ≥ 70 · <strong>D</strong> &lt; 70
                    </div>
                </div>

                <form action="{{ route($routePrefix.'.grades.store') }}" method="POST">
                    @csrf
                    <input type="hidden" name="grading_period_id" value="{{ $period->id }}">
                    <input type="hidden" name="extracurricular_id" value="{{ $extracurricular->id }}">

                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm text-slate-700" id="grades-sheet-table">
                            <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase font-semibold text-slate-500">
                                <tr>
                                    <th class="px-6 py-4 w-12">No</th>
                                    <th class="px-6 py-4">Data Siswa</th>
                                    <th class="px-6 py-4">Rekap Kehadiran</th>
                                    <th class="px-6 py-4 w-32">Nilai Siswa</th>
                                    <th class="px-6 py-4 w-20 text-center">Predikat</th>
                                    <th class="px-6 py-4">Catatan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse ($students as $index => $student)
                                    @php
                                        $grade = $grades->get($student->id);
                                        $summary = $attendanceSummary[$student->id] ?? ['hadir' => 0, 'izin' => 0, 'sakit' => 0, 'alpa' => 0, 'percent' => 0];
                                        $scoreValue = old("grades.{$student->id}.score", $grade?->score);
                                        $numericScore = $scoreValue !== null && $scoreValue !== '' ? (int) $scoreValue : null;
                                        $predicate = \App\Models\Grade::predicateFor($numericScore);
                                    @endphp
                                    <tr data-grade-row
                                        data-search="{{ strtolower($student->full_name . ' ' . $student->nis) }}"
                                        data-grade="{{ $student->grade_class }}"
                                        data-gender="{{ $student->gender }}"
                                        data-predicate="{{ $predicate }}"
                                        class="hover:bg-slate-50/80 transition-colors">
                                        <td class="px-6 py-4 text-slate-400 font-medium grade-row-number">{{ $index + 1 }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="font-bold text-slate-900">{{ $student->full_name }}</div>
                                            <div class="text-xs text-slate-500">
                                                NIS: {{ $student->nis }} | Kelas: {{ $student->grade_class }} | {{ $student->gender === 'P' ? 'Perempuan' : 'Laki-laki' }}
                                            </div>
                                            @if ($grade?->grader)
                                                <div class="text-[11px] text-slate-400 mt-0.5">
                                                    Dinilai oleh: {{ $grade->grader->name }}
                                                </div>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 text-xs whitespace-nowrap">
                                            <div class="font-bold text-slate-800">{{ $summary['percent'] }}% hadir</div>
                                            <div>
                                                <span class='inline-flex items-center px-1 py-0.5 rounded-md text-xs font-semibold bg-emerald-100 text-emerald-800'>H {{ $summary['hadir'] }} </span>  
                                                <span class='inline-flex items-center px-1 py-0.5 rounded-md text-xs font-semibold bg-blue-100 text-blue-800'>I {{ $summary['izin'] }} </span>
                                                <span class='inline-flex items-center px-1 py-0.5 rounded-md text-xs font-semibold bg-yellow-100 text-yellow-800'>S {{ $summary['sakit'] }} </span> 
                                                <span class='inline-flex items-center px-1 py-0.5 rounded-md text-xs font-semibold bg-red-100 text-red-800'>A {{ $summary['alpa'] }}</span> 
 

                                                  
                                            </div>
                                        </td>
                                        <td class="px-6 py-4">
                                            <input type="number" min="0" max="100" step="1"
                                                name="grades[{{ $student->id }}][score]"
                                                value="{{ $scoreValue }}"
                                                data-score-input
                                                @disabled(! $canEdit)
                                                placeholder="Belum dinilai"
                                                class="w-28 px-3 py-1.5 text-sm rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-indigo-500 disabled:bg-slate-100 disabled:text-slate-500">
                                        </td>
                                        <td class="px-6 py-4 text-center">
                                            <span data-predicate class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-slate-100 text-slate-700 font-extrabold text-sm">
                                                {{ $predicate }}
                                            </span>
                                        </td>
                                        <td class="px-6 py-4">
                                            <input type="text" maxlength="500"
                                                name="grades[{{ $student->id }}][note]"
                                                value="{{ old("grades.{$student->id}.note", $grade?->note) }}"
                                                @disabled(! $canEdit)
                                                placeholder="Catatan pertimbangan nilai (opsional)..."
                                                class="w-full min-w-[220px] px-3 py-1.5 text-xs rounded-lg border border-slate-300 focus:outline-none focus:ring-1 focus:ring-indigo-500 disabled:bg-slate-100 disabled:text-slate-500">
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="px-6 py-12 text-center text-slate-400">
                                            Belum ada siswa aktif (disetujui) di ekstrakurikuler {{ $extracurricular->name }}.
                                        </td>
                                    </tr>
                                @endforelse

                                @if ($students->isNotEmpty())
                                    <tr id="no-filtered-grade-students-row" class="hidden">
                                        <td colspan="6" class="px-6 py-10 text-center text-slate-400 text-xs sm:text-sm">
                                            Tidak ada siswa yang cocok dengan pencarian atau filter yang dipilih.
                                        </td>
                                    </tr>
                                @endif
                            </tbody>
                        </table>
                    </div>

                    @if ($students->isNotEmpty() && $canEdit)
                        <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <p class="text-xs text-slate-500">Siswa yang nilainya dikosongkan akan ditandai <strong>Belum dinilai</strong>.</p>
                            <button type="submit"
                                class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-sm transition-colors cursor-pointer">
                                Simpan Nilai
                            </button>
                        </div>
                    @endif
                </form>
            </div>
        @endif
    @endif
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const predicateFor = (value) => {
            if (value === '' || value === null || Number.isNaN(Number(value))) {
                return '-';
            }
            const score = Number(value);
            if (score >= 90) {
                return 'A';
            }
            if (score >= 80) {
                return 'B';
            }
            if (score >= 70) {
                return 'C';
            }
            return 'D';
        };

        const searchInput = document.getElementById('grade-filter-search');
        const kelasSelect = document.getElementById('grade-filter-kelas');
        const genderSelect = document.getElementById('grade-filter-gender');
        const statusSelect = document.getElementById('grade-filter-status');
        const resetBtn = document.getElementById('grade-filter-reset');
        const visibleCountEl = document.getElementById('visible-grade-students-count');
        const emptyRow = document.getElementById('no-filtered-grade-students-row');

        const applyGradeFilters = () => {
            const searchVal = (searchInput?.value || '').trim().toLowerCase();
            const kelasVal = kelasSelect?.value || '';
            const genderVal = genderSelect?.value || '';
            const statusVal = statusSelect?.value || '';

            let visibleCount = 0;

            document.querySelectorAll('[data-grade-row]').forEach((row) => {
                const matchSearch = !searchVal || (row.dataset.search || '').includes(searchVal);
                const matchKelas = !kelasVal || row.dataset.grade === kelasVal;
                const matchGender = !genderVal || row.dataset.gender === genderVal;

                const rowPred = row.dataset.predicate || '-';
                let matchStatus = true;
                if (statusVal === 'graded') {
                    matchStatus = rowPred !== '-';
                } else if (statusVal === 'ungraded') {
                    matchStatus = rowPred === '-';
                } else if (statusVal) {
                    matchStatus = rowPred === statusVal;
                }

                const isVisible = matchSearch && matchKelas && matchGender && matchStatus;
                row.classList.toggle('hidden', !isVisible);

                if (isVisible) {
                    visibleCount++;
                    const numCell = row.querySelector('.grade-row-number');
                    if (numCell) {
                        numCell.textContent = visibleCount;
                    }
                }
            });

            if (visibleCountEl) {
                visibleCountEl.textContent = visibleCount;
            }
            if (emptyRow) {
                emptyRow.classList.toggle('hidden', visibleCount > 0);
            }
        };

        document.querySelectorAll('[data-score-input]').forEach((input) => {
            input.addEventListener('input', () => {
                const row = input.closest('[data-grade-row]');
                if (!row) {
                    return;
                }
                const pred = predicateFor(input.value);
                row.dataset.predicate = pred;
                const badge = row.querySelector('[data-predicate]');
                if (badge) {
                    badge.textContent = pred;
                }
                applyGradeFilters();
            });
        });

        if (searchInput) {
            searchInput.addEventListener('input', applyGradeFilters);
        }
        [kelasSelect, genderSelect, statusSelect].forEach((el) => {
            if (el) {
                el.addEventListener('change', applyGradeFilters);
            }
        });

        if (resetBtn) {
            resetBtn.addEventListener('click', () => {
                if (searchInput) {
                    searchInput.value = '';
                }
                if (kelasSelect) {
                    kelasSelect.value = '';
                }
                if (genderSelect) {
                    genderSelect.value = '';
                }
                if (statusSelect) {
                    statusSelect.value = '';
                }
                applyGradeFilters();
            });
        }

        applyGradeFilters();
    });
</script>
@endpush
@endsection
