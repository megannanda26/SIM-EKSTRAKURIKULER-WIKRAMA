{{-- Sidebar Navigasi Floating Khusus Admin, Instructor, dan Student --}}
@php
    $user = auth()->user();
    $role = $user?->role;
    $roleName = match($role) {
        'admin' => 'Administrator',
        'instructor' => 'Pembina Ekskul',
        'student' => 'Siswa',
        default => 'Pengguna'
    };
    $roleBadgeClass = match($role) {
        'admin' => 'bg-rose-50 text-rose-700 border-rose-200',
        'instructor' => 'bg-blue-50 text-blue-700 border-blue-200',
        'student' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        default => 'bg-slate-50 text-slate-700 border-slate-200'
    };
    $panelTitle = match($role) {
        'admin' => 'Panel Admin',
        'instructor' => 'Panel Pembina',
        'student' => 'Panel Siswa',
        default => 'Panel Pengguna'
    };

    // Deteksi apakah sedang berada di halaman general / umum
    $isGeneralPage = request()->routeIs('home') || request()->routeIs('achievements.*') || request()->routeIs('student.extracurriculars.index');
@endphp

<style>
    /* Styling Floating Sidebar: Collapsed vs Expanded pada Desktop (lg+) */
    @media (min-width: 1024px) {
        #sidebar-panel.is-collapsed {
            width: 70px;
        }
        #sidebar-panel:not(.is-collapsed) {
            width: 18rem; /* 288px */
        }

        /* Saat collapsed: sembunyikan teks label, info profil & badge */
        #sidebar-panel.is-collapsed .sidebar-text,
        #sidebar-panel.is-collapsed .sidebar-section-title,
        #sidebar-panel.is-collapsed .sidebar-user-details {
            display: none !important;
        }

        /* Saat collapsed: tampilkan divider garis kecil pengganti judul section */
        #sidebar-panel.is-collapsed .sidebar-section-divider {
            display: block !important;
        }
        #sidebar-panel:not(.is-collapsed) .sidebar-section-divider {
            display: none !important;
        }

        /* Tooltip melayang saat collapsed pada hover */
        #sidebar-panel.is-collapsed .sidebar-nav-item:hover .sidebar-tooltip,
        #sidebar-panel.is-collapsed .sidebar-footer-btn:hover .sidebar-tooltip,
        #sidebar-panel.is-collapsed .sidebar-user-card:hover .sidebar-tooltip {
            display: block !important;
            opacity: 1 !important;
        }
        #sidebar-panel:not(.is-collapsed) .sidebar-tooltip {
            display: none !important;
        }

        /* Perataan tengah saat collapsed */
        #sidebar-panel.is-collapsed .sidebar-nav-item {
            justify-content: center !important;
            padding-left: 0.5rem !important;
            padding-right: 0.5rem !important;
        }
        #sidebar-panel.is-collapsed .sidebar-header {
            justify-content: center !important;
            padding-left: 0.5rem !important;
            padding-right: 0.5rem !important;
        }
        #sidebar-panel.is-collapsed .sidebar-user-card {
            justify-content: center !important;
            padding-left: 0.25rem !important;
            padding-right: 0.25rem !important;
            background: transparent !important;
            border-color: transparent !important;
        }
        #sidebar-panel.is-collapsed .sidebar-footer-btn {
            justify-content: center !important;
            padding-left: 0.5rem !important;
            padding-right: 0.5rem !important;
        }
    }

    @media (max-width: 1023px) {
        #sidebar-panel {
            width: 18rem; /* 288px pada mobile drawer */
        }
        #sidebar-panel .sidebar-section-divider,
        #sidebar-panel .sidebar-tooltip {
            display: none !important;
        }
    }
</style>

{{-- Backdrop Overlay untuk Mobile --}}
<div id="sidebar-backdrop"
    class="fixed inset-0 z-40 bg-slate-950/50 backdrop-blur-xs lg:hidden hidden transition-opacity duration-300 ease-out"
    aria-hidden="true"></div>

{{-- Sidebar Floating Panel --}}
<aside id="sidebar-panel"
    data-collapsed="true"
    data-is-general="{{ $isGeneralPage ? 'true' : 'false' }}"
    class="fixed left-0 top-20 bottom-0 z-40 bg-white/95 backdrop-blur-md border-r border-slate-200/90 shadow-lg hover:shadow-2xl flex flex-col justify-between transition-all duration-300 ease-in-out -translate-x-full lg:translate-x-0 is-collapsed"
    aria-label="Sidebar Navigasi">

    {{-- Bagian Atas: Header & Menu Link --}}
    <div class="flex-1 overflow-y-auto px-3 py-4 scrollbar-thin border border-blue-500 p-4">
        {{-- Header Sidebar: Judul Panel & Tombol Collapse / Close --}}
        <div class="sidebar-header flex items-center justify-between pb-3 mb-3 border-b border-slate-100">

            <div class="flex items-center space-x-1 shrink-0">
                {{-- Tombol Toggle Collapse/Expand pada Layar Desktop --}}
                <button id="sidebar-collapse-toggle-btn" type="button"
                    class="hidden lg:flex p-1.5 rounded-lg text-slate-400 hover:text-blue-900 hover:bg-slate-100 transition-colors"
                    title="Lipat / Buka Sidebar"
                    aria-label="Toggle Sidebar">
                    <svg id="sidebar-collapse-icon" class="w-4 h-4 transition-transform duration-300 rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 19l-7-7 7-7m8 14l-7-7 7-7" />
                    </svg>
                </button>

                {{-- Tombol Tutup Khusus Mobile Drawer --}}
                <button id="sidebar-close-btn" type="button"
                    class="lg:hidden p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition-colors"
                    aria-label="Tutup menu sidebar">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>


        {{-- Navigasi Menu Sesuai Role --}}
        <nav class="space-y-4">
            {{-- MENU ADMINISTRATOR --}}
            @if ($user->isAdmin())
                <div>
                    <div class="sidebar-section-title px-2 mb-1.5 text-[11px] font-bold tracking-wider text-slate-400 uppercase">
                        Menu Admin
                    </div>
                    <div class="sidebar-section-divider w-8 mx-auto my-2 border-t border-slate-200"></div>

                    <ul class="space-y-1">
                        <li>
                            <a href="{{ route('admin.dashboard') }}"
                                class="sidebar-nav-item flex items-center h-10 px-2.5 rounded-xl text-sm font-semibold transition-all group relative {{ request()->routeIs('admin.dashboard') ? 'bg-blue-900 text-white shadow-xs' : 'text-slate-600 hover:text-blue-900 hover:bg-slate-100' }}">
                                <div class="w-7 h-7 flex items-center justify-center shrink-0">
                                    <svg class="w-5 h-5 {{ request()->routeIs('admin.dashboard') ? 'text-amber-400' : 'text-slate-400 group-hover:text-blue-900' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                                    </svg>
                                </div>
                                <span class="sidebar-text ml-2.5 truncate">Dashboard</span>
                                <div class="sidebar-tooltip absolute left-full ml-3 px-2.5 py-1.5 bg-slate-900 text-white text-xs font-semibold rounded-lg shadow-xl whitespace-nowrap z-50 pointer-events-none hidden">
                                    Dashboard
                                </div>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('admin.extracurriculars.index') }}"
                                class="sidebar-nav-item flex items-center h-10 px-2.5 rounded-xl text-sm font-semibold transition-all group relative {{ request()->routeIs('admin.extracurriculars.*') ? 'bg-blue-900 text-white shadow-xs' : 'text-slate-600 hover:text-blue-900 hover:bg-slate-100' }}">
                                <div class="w-7 h-7 flex items-center justify-center shrink-0">
                                    <svg class="w-5 h-5 {{ request()->routeIs('admin.extracurriculars.*') ? 'text-amber-400' : 'text-slate-400 group-hover:text-blue-900' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                                    </svg>
                                </div>
                                <span class="sidebar-text ml-2.5 truncate">Kelola Ekskul</span>
                                <div class="sidebar-tooltip absolute left-full ml-3 px-2.5 py-1.5 bg-slate-900 text-white text-xs font-semibold rounded-lg shadow-xl whitespace-nowrap z-50 pointer-events-none hidden">
                                    Kelola Ekskul
                                </div>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('admin.registrations.index') }}"
                                class="sidebar-nav-item flex items-center h-10 px-2.5 rounded-xl text-sm font-semibold transition-all group relative {{ request()->routeIs('admin.registrations.*') ? 'bg-blue-900 text-white shadow-xs' : 'text-slate-600 hover:text-blue-900 hover:bg-slate-100' }}">
                                <div class="w-7 h-7 flex items-center justify-center shrink-0">
                                    <svg class="w-5 h-5 {{ request()->routeIs('admin.registrations.*') ? 'text-amber-400' : 'text-slate-400 group-hover:text-blue-900' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                                    </svg>
                                </div>
                                <span class="sidebar-text ml-2.5 truncate">Pendaftaran Siswa</span>
                                <div class="sidebar-tooltip absolute left-full ml-3 px-2.5 py-1.5 bg-slate-900 text-white text-xs font-semibold rounded-lg shadow-xl whitespace-nowrap z-50 pointer-events-none hidden">
                                    Pendaftaran Siswa
                                </div>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('admin.achievements.index') }}"
                                class="sidebar-nav-item flex items-center h-10 px-2.5 rounded-xl text-sm font-semibold transition-all group relative {{ request()->routeIs('admin.achievements.*') ? 'bg-blue-900 text-white shadow-xs' : 'text-slate-600 hover:text-blue-900 hover:bg-slate-100' }}">
                                <div class="w-7 h-7 flex items-center justify-center shrink-0">
                                    <svg class="w-5 h-5 {{ request()->routeIs('admin.achievements.*') ? 'text-amber-400' : 'text-slate-400 group-hover:text-blue-900' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z" />
                                    </svg>
                                </div>
                                <span class="sidebar-text ml-2.5 truncate">Kelola Prestasi</span>
                                <div class="sidebar-tooltip absolute left-full ml-3 px-2.5 py-1.5 bg-slate-900 text-white text-xs font-semibold rounded-lg shadow-xl whitespace-nowrap z-50 pointer-events-none hidden">
                                    Kelola Prestasi
                                </div>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('admin.grades.index') }}"
                                class="sidebar-nav-item flex items-center h-10 px-2.5 rounded-xl text-sm font-semibold transition-all group relative {{ request()->routeIs('admin.grades.*') ? 'bg-blue-900 text-white shadow-xs' : 'text-slate-600 hover:text-blue-900 hover:bg-slate-100' }}">
                                <div class="w-7 h-7 flex items-center justify-center shrink-0">
                                    <svg class="w-5 h-5 {{ request()->routeIs('admin.grades.*') ? 'text-amber-400' : 'text-slate-400 group-hover:text-blue-900' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z" />
                                    </svg>
                                </div>
                                <span class="sidebar-text ml-2.5 truncate">Penilaian Siswa</span>
                                <div class="sidebar-tooltip absolute left-full ml-3 px-2.5 py-1.5 bg-slate-900 text-white text-xs font-semibold rounded-lg shadow-xl whitespace-nowrap z-50 pointer-events-none hidden">
                                    Penilaian Siswa
                                </div>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('admin.grading-periods.index') }}"
                                class="sidebar-nav-item flex items-center h-10 px-2.5 rounded-xl text-sm font-semibold transition-all group relative {{ request()->routeIs('admin.grading-periods.*') ? 'bg-blue-900 text-white shadow-xs' : 'text-slate-600 hover:text-blue-900 hover:bg-slate-100' }}">
                                <div class="w-7 h-7 flex items-center justify-center shrink-0">
                                    <svg class="w-5 h-5 {{ request()->routeIs('admin.grading-periods.*') ? 'text-amber-400' : 'text-slate-400 group-hover:text-blue-900' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z" />
                                    </svg>
                                </div>
                                <span class="sidebar-text ml-2.5 truncate">Semester Penilaian</span>
                                <div class="sidebar-tooltip absolute left-full ml-3 px-2.5 py-1.5 bg-slate-900 text-white text-xs font-semibold rounded-lg shadow-xl whitespace-nowrap z-50 pointer-events-none hidden">
                                    Semester Penilaian
                                </div>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('admin.users.index') }}"
                                class="sidebar-nav-item flex items-center h-10 px-2.5 rounded-xl text-sm font-semibold transition-all group relative {{ request()->routeIs('admin.users.*') ? 'bg-blue-900 text-white shadow-xs' : 'text-slate-600 hover:text-blue-900 hover:bg-slate-100' }}">
                                <div class="w-7 h-7 flex items-center justify-center shrink-0">
                                    <svg class="w-5 h-5 {{ request()->routeIs('admin.users.*') ? 'text-amber-400' : 'text-slate-400 group-hover:text-blue-900' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                                    </svg>
                                </div>
                                <span class="sidebar-text ml-2.5 truncate">Kelola Akun</span>
                                <div class="sidebar-tooltip absolute left-full ml-3 px-2.5 py-1.5 bg-slate-900 text-white text-xs font-semibold rounded-lg shadow-xl whitespace-nowrap z-50 pointer-events-none hidden">
                                    Kelola Akun
                                </div>
                            </a>
                        </li>
                    </ul>
                </div>
            @endif

            {{-- MENU PEMBINA / INSTRUCTOR --}}
            @if ($user->isInstructor())
                <div>
                    <div class="sidebar-section-title px-2 mb-1.5 text-[11px] font-bold tracking-wider text-slate-400 uppercase">
                        Menu Pembina
                    </div>
                    <div class="sidebar-section-divider w-8 mx-auto my-2 border-t border-slate-200"></div>

                    <ul class="space-y-1">
                        <li>
                            <a href="{{ route('instructor.dashboard') }}"
                                class="sidebar-nav-item flex items-center h-10 px-2.5 rounded-xl text-sm font-semibold transition-all group relative {{ request()->routeIs('instructor.dashboard') ? 'bg-blue-900 text-white shadow-xs' : 'text-slate-600 hover:text-blue-900 hover:bg-slate-100' }}">
                                <div class="w-7 h-7 flex items-center justify-center shrink-0">
                                    <svg class="w-5 h-5 {{ request()->routeIs('instructor.dashboard') ? 'text-amber-400' : 'text-slate-400 group-hover:text-blue-900' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                                    </svg>
                                </div>
                                <span class="sidebar-text ml-2.5 truncate">Dashboard</span>
                                <div class="sidebar-tooltip absolute left-full ml-3 px-2.5 py-1.5 bg-slate-900 text-white text-xs font-semibold rounded-lg shadow-xl whitespace-nowrap z-50 pointer-events-none hidden">
                                    Dashboard
                                </div>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('instructor.activities.index') }}"
                                class="sidebar-nav-item flex items-center h-10 px-2.5 rounded-xl text-sm font-semibold transition-all group relative {{ request()->routeIs('instructor.activities.*') || request()->routeIs('instructor.attendances.*') ? 'bg-blue-900 text-white shadow-xs' : 'text-slate-600 hover:text-blue-900 hover:bg-slate-100' }}">
                                <div class="w-7 h-7 flex items-center justify-center shrink-0">
                                    <svg class="w-5 h-5 {{ request()->routeIs('instructor.activities.*') || request()->routeIs('instructor.attendances.*') ? 'text-amber-400' : 'text-slate-400 group-hover:text-blue-900' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                                    </svg>
                                </div>
                                <span class="sidebar-text ml-2.5 truncate">Kegiatan & Presensi</span>
                                <div class="sidebar-tooltip absolute left-full ml-3 px-2.5 py-1.5 bg-slate-900 text-white text-xs font-semibold rounded-lg shadow-xl whitespace-nowrap z-50 pointer-events-none hidden">
                                    Kegiatan & Presensi
                                </div>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('instructor.grades.index') }}"
                                class="sidebar-nav-item flex items-center h-10 px-2.5 rounded-xl text-sm font-semibold transition-all group relative {{ request()->routeIs('instructor.grades.*') ? 'bg-blue-900 text-white shadow-xs' : 'text-slate-600 hover:text-blue-900 hover:bg-slate-100' }}">
                                <div class="w-7 h-7 flex items-center justify-center shrink-0">
                                    <svg class="w-5 h-5 {{ request()->routeIs('instructor.grades.*') ? 'text-amber-400' : 'text-slate-400 group-hover:text-blue-900' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z" />
                                    </svg>
                                </div>
                                <span class="sidebar-text ml-2.5 truncate">Penilaian Siswa</span>
                                <div class="sidebar-tooltip absolute left-full ml-3 px-2.5 py-1.5 bg-slate-900 text-white text-xs font-semibold rounded-lg shadow-xl whitespace-nowrap z-50 pointer-events-none hidden">
                                    Penilaian Siswa
                                </div>
                            </a>
                        </li>
                    </ul>
                </div>
            @endif

            {{-- MENU SISWA / STUDENT --}}
            @if ($user->isStudent())
                <div>
                    <div class="sidebar-section-title px-2 mb-1.5 text-[11px] font-bold tracking-wider text-slate-400 uppercase">
                        Menu Siswa
                    </div>
                    <div class="sidebar-section-divider w-8 mx-auto my-2 border-t border-slate-200"></div>

                    <ul class="space-y-1">
                        <li>
                            <a href="{{ route('student.dashboard') }}"
                                class="sidebar-nav-item flex items-center h-10 px-2.5 rounded-xl text-sm font-semibold transition-all group relative {{ request()->routeIs('student.dashboard') ? 'bg-blue-900 text-white shadow-xs' : 'text-slate-600 hover:text-blue-900 hover:bg-slate-100' }}">
                                <div class="w-7 h-7 flex items-center justify-center shrink-0">
                                    <svg class="w-5 h-5 {{ request()->routeIs('student.dashboard') ? 'text-amber-400' : 'text-slate-400 group-hover:text-blue-900' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                                    </svg>
                                </div>
                                <span class="sidebar-text ml-2.5 truncate">Dashboard Siswa</span>
                                <div class="sidebar-tooltip absolute left-full ml-3 px-2.5 py-1.5 bg-slate-900 text-white text-xs font-semibold rounded-lg shadow-xl whitespace-nowrap z-50 pointer-events-none hidden">
                                    Dashboard Siswa
                                </div>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('student.attendances.index') }}"
                                class="sidebar-nav-item flex items-center h-10 px-2.5 rounded-xl text-sm font-semibold transition-all group relative {{ request()->routeIs('student.attendances.*') ? 'bg-blue-900 text-white shadow-xs' : 'text-slate-600 hover:text-blue-900 hover:bg-slate-100' }}">
                                <div class="w-7 h-7 flex items-center justify-center shrink-0">
                                    <svg class="w-5 h-5 {{ request()->routeIs('student.attendances.*') ? 'text-amber-400' : 'text-slate-400 group-hover:text-blue-900' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                </div>
                                <span class="sidebar-text ml-2.5 truncate">Presensi Saya</span>
                                <div class="sidebar-tooltip absolute left-full ml-3 px-2.5 py-1.5 bg-slate-900 text-white text-xs font-semibold rounded-lg shadow-xl whitespace-nowrap z-50 pointer-events-none hidden">
                                    Presensi Saya
                                </div>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('student.extracurriculars.index') }}"
                                class="sidebar-nav-item flex items-center h-10 px-2.5 rounded-xl text-sm font-semibold transition-all group relative {{ request()->routeIs('student.extracurriculars.*') ? 'bg-blue-900 text-white shadow-xs' : 'text-slate-600 hover:text-blue-900 hover:bg-slate-100' }}">
                                <div class="w-7 h-7 flex items-center justify-center shrink-0">
                                    <svg class="w-5 h-5 {{ request()->routeIs('student.extracurriculars.*') ? 'text-amber-400' : 'text-slate-400 group-hover:text-blue-900' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                                    </svg>
                                </div>
                                <span class="sidebar-text ml-2.5 truncate">Pilihan Ekskul</span>
                                <div class="sidebar-tooltip absolute left-full ml-3 px-2.5 py-1.5 bg-slate-900 text-white text-xs font-semibold rounded-lg shadow-xl whitespace-nowrap z-50 pointer-events-none hidden">
                                    Pilihan Ekskul
                                </div>
                            </a>
                        </li>
                    </ul>
                </div>
            @endif

        </nav>
    </div>
</aside>
