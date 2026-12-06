<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>{{ $title ?? 'SIM Ekstrakurikuler - Portal Kesiswaan & Prestasi' }}</title>

    <!-- Google Fonts: Plus Jakarta Sans -->
     <link rel="icon" type="image/png" href="{{ asset('images/smkwikrama.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Yajra / DataTables CSS (CDN) -->
    <link rel="stylesheet" href="https://cdn.datatables.net/3.1.6/css/dataTables.dataTables.min.css">

    <!-- Tailwind CSS & Vite Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
        }
    </style>

    @stack('styles')
</head>
<body class="min-h-screen flex flex-col bg-slate-50 text-slate-800 antialiased selection:bg-indigo-600 selection:text-white relative">
    <x-navbar />

    {{-- Floating Sidebar Khusus Pengguna Login (Admin, Instructor, Student) --}}
    @auth
        <x-sidebar />
    @endauth

    {{-- Area Konten Halaman Utama (Layout dasar tidak terpengaruh oleh floating sidebar) --}}
    <main class="flex-1">
        @yield('content')
    </main>

    <x-footer />

    <x-logout-modal />
    <x-confirm-modal />

    <!-- Chart.js (CDN) -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js" defer></script>

    <!-- jQuery & Yajra DataTables (CDN) -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/3.1.6/js/dataTables.min.js"></script>
    <script>
        window.adminDataTableLanguage = {
            processing: 'Memuat data...',
            search: 'Cari:',
            lengthMenu: 'Tampilkan _MENU_ data',
            info: 'Menampilkan _START_–_END_ dari _TOTAL_ data',
            infoEmpty: 'Tidak ada data',
            infoFiltered: '(difilter dari _MAX_ total data)',
            zeroRecords: 'Tidak ada data yang sesuai dengan pencarian atau filter.',
            emptyTable: 'Tidak ada data yang sesuai dengan pencarian atau filter.',
            paginate: {
                first: 'Awal',
                last: 'Akhir',
                next: 'Berikutnya',
                previous: 'Sebelumnya'
            }
        };
    </script>

    @stack('scripts')
</body>
</html>
