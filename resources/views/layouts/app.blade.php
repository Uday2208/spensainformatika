<!DOCTYPE html>
<html lang="id">
<head>
 <meta charset="UTF-8">
 <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
 <title>@yield('title', 'Dashboard') — {{ $app_settings['app_name'] ?? 'Sistem Akademik' }}</title>
 <!-- Favicon -->
    @if(!empty($app_settings['app_logo']))
        @if(str_starts_with($app_settings['app_logo'], 'data:image'))
 <link rel="icon" type="image/png" href="{{ $app_settings['app_logo'] }}">
        @else
 <link rel="icon" type="image/png" href="{{ asset('uploads/logo/' . $app_settings['app_logo']) }}">
        @endif
    @else
 <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @endif
 @include('partials.pwa-head')
 @vite(['resources/css/app.css', 'resources/js/app.js'])
 <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.1/dist/cdn.min.js" integrity="sha384-l8f0VcPi/M1iHPv8egOnY/15TDwqgbOR1anMIJWvU6nLRgZVLTLSaNqi/TOoT5Fh" crossorigin="anonymous"></script>
 <script src="https://cdn.jsdelivr.net/npm/chart.js@4.5.1/dist/chart.umd.min.js" integrity="sha384-jb8JQMbMoBUzgWatfe6COACi2ljcDdZQ2OxczGA3bGNeWe+6DChMTBJemed7ZnvJ" crossorigin="anonymous"></script>
    @include('partials.design-system')
 <style>
        /* Custom compact styling */
        body { color: #1C2E24; }
        [x-cloak] { display: none !important; }
        .scrollbar-hide::-webkit-scrollbar { display: none; }
        .scrollbar-hide { -ms-overflow-style: none; scrollbar-width: none; }
        
        /* Custom slim scrollbar for sidebar */
        .sidebar-scroll::-webkit-scrollbar { width: 5px; }
        .sidebar-scroll::-webkit-scrollbar-track { background: transparent; }
        .sidebar-scroll::-webkit-scrollbar-thumb { background: rgba(255, 255, 255, 0.2); border-radius: 4px; }
        .sidebar-scroll::-webkit-scrollbar-thumb:hover { background: rgba(255, 255, 255, 0.4); }
        .sidebar-scroll { scrollbar-width: thin; scrollbar-color: rgba(255, 255, 255, 0.2) transparent; }
 </style>
</head>
<body class="antialiased flex h-screen overflow-hidden" x-data="{ sidebarOpen: false, avatarModalOpen: false }">
 <a href="#konten" class="sp-skip">Lewati ke konten</a>

 <!-- Overlay -->
 <div x-cloak x-show="sidebarOpen" 
         x-transition:enter="transition-opacity ease-linear duration-300"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition-opacity ease-linear duration-300"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         @click="sidebarOpen = false" 
         class="fixed inset-0 bg-black/50 z-40 lg:hidden {{ auth()->user()->role === 'siswa' ? 'sp-overlay-siswa' : '' }}"></div>

 <!-- Sidebar -->
 <div id="sidebar-utama" aria-label="Sidebar navigasi" :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'" 
         class="fixed inset-y-0 left-0 z-50 w-[min(85vw,270px)] flex flex-col h-full sp-sidebar {{ auth()->user()->role === 'siswa' ? 'sp-sidebar-siswa' : '' }} text-white transform transition-transform duration-300 ease-in-out lg:translate-x-0 lg:static lg:inset-auto lg:flex lg:h-screen lg:w-[260px] lg:flex-col sp-shadow">
        
 <!-- Sidebar Header -->
 <div class="flex items-center justify-between h-[60px] px-6 bg-[#06472F] border-b border-white/10">
 <a href="{{ url('/') }}" class="flex items-center gap-3 hover:opacity-90 transition-opacity" title="Menuju Halaman Utama">
                @if(!empty($app_settings['app_logo']))
 <div class="w-8 h-8 rounded-lg overflow-hidden bg-white shadow-inner flex-shrink-0 flex items-center justify-center p-0.5">
                        @if(str_starts_with($app_settings['app_logo'], 'data:image'))
 <img src="{{ $app_settings['app_logo'] }}" class="w-full h-full object-contain" alt="Logo">
                        @else
 <img src="{{ asset('uploads/logo/' . $app_settings['app_logo']) }}" class="w-full h-full object-contain" alt="Logo" onerror="this.style.display='none'">
                        @endif
 </div>
                @else
 <div class="w-8 h-8 bg-white rounded-lg flex items-center justify-center text-blue-900 font-bold text-xl shadow-inner flex-shrink-0">
                        {{ substr($app_settings['app_name'] ?? 'S', 0, 1) }}
 </div>
                @endif
 <div>
 <h2 class="text-sm font-bold tracking-wider leading-tight">{{ $app_settings['app_name'] ?? 'SPENSA' }}</h2>
 <p class="text-[10px] text-blue-200 uppercase tracking-widest">{{ $app_settings['app_subname'] ?? 'Presensi Digital' }}</p>
 </div>
 </a>
 <!-- Close button for mobile -->
 <button @click="sidebarOpen = false" aria-label="Tutup menu" class="lg:hidden min-h-[44px] min-w-[44px] p-2 rounded-md text-blue-200 hover:text-white hover:bg-white/10 transition-colors">
 <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
 </button>
 </div>

 <!-- Sidebar Navigation -->
 <nav aria-label="Menu utama" class="flex-1 overflow-y-auto overscroll-contain py-4 px-3 space-y-6 sidebar-scroll pb-24">
            
            @if(auth()->user()->role == 'admin')
 <!-- Menu Admin -->
 <div>
 <p class="px-3 text-xs font-semibold text-blue-300 uppercase tracking-wider mb-2">Menu Utama</p>
 <div class="space-y-1">
 <a href="{{ url('/app/dashboard-admin') }}" class="flex items-center gap-3 px-3 py-3 rounded-xl text-sm font-medium {{ request()->is('app/dashboard-admin') ? 'bg-blue-950/50 text-white relative before:absolute before:left-0 before:top-2 before:bottom-2 before:w-1.5 before:bg-[#FFF18A] before:rounded-r-full shadow-inner' : 'text-blue-100 hover:bg-white/10 hover:text-white' }} transition-all min-h-[44px]">
 <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path></svg>
                        Dashboard
 </a>
 </div>
 </div>

 <!-- Master Data Admin -->
 <div>
 <p class="px-3 text-xs font-semibold text-blue-300 uppercase tracking-wider mb-2">Manajemen Pengguna</p>
 <div class="space-y-1">
 <a href="{{ url('/app/admin/data-guru') }}" class="flex items-center gap-3 px-3 py-3 rounded-xl text-sm font-medium {{ request()->is('app/admin/data-guru*') ? 'bg-blue-950/50 text-white relative before:absolute before:left-0 before:top-2 before:bottom-2 before:w-1.5 before:bg-[#FFF18A] before:rounded-r-full shadow-inner' : 'text-blue-100 hover:bg-white/10 hover:text-white' }} transition-all min-h-[44px]">
 <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5.121 17.804A13.937 13.937 0 0112 16c2.5 0 4.847.655 6.879 1.804M15 10a3 3 0 11-6 0 3 3 0 016 0zm6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        Data Guru
 </a>
 <a href="{{ url('/app/admin/data-kelas') }}" class="flex items-center gap-3 px-3 py-3 rounded-xl text-sm font-medium {{ request()->is('app/admin/data-kelas*') ? 'bg-blue-950/50 text-white relative before:absolute before:left-0 before:top-2 before:bottom-2 before:w-1.5 before:bg-[#FFF18A] before:rounded-r-full shadow-inner' : 'text-blue-100 hover:bg-white/10 hover:text-white' }} transition-all min-h-[44px]">
 <svg class="w-5 h-5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
                        Data Kelas
 </a>
 <a href="{{ url('/app/admin/data-siswa') }}" class="flex items-center gap-3 px-3 py-3 rounded-xl text-sm font-medium {{ request()->is('app/admin/data-siswa*') ? 'bg-blue-950/50 text-white relative before:absolute before:left-0 before:top-2 before:bottom-2 before:w-1.5 before:bg-[#FFF18A] before:rounded-r-full shadow-inner' : 'text-blue-100 hover:bg-white/10 hover:text-white' }} transition-all min-h-[44px]">
 <svg class="w-5 h-5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                        Data Siswa
 </a>
 </div>
 </div>

 <!-- Pengaturan Admin -->
 <div>
 <p class="px-3 text-xs font-semibold text-blue-300 uppercase tracking-wider mb-2">Moderasi & Pengaturan</p>
 <div class="space-y-1">
 <a href="{{ url('/app/admin/kelola-komentar') }}" class="flex items-center gap-3 px-3 py-3 rounded-xl text-sm font-medium {{ request()->is('app/admin/kelola-komentar*') ? 'bg-blue-950/50 text-white relative before:absolute before:left-0 before:top-2 before:bottom-2 before:w-1.5 before:bg-[#FFF18A] before:rounded-r-full shadow-inner' : 'text-blue-100 hover:bg-white/10 hover:text-white' }} transition-all min-h-[44px]">
 <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"></path></svg>
                        Kelola Komentar
 </a>
 <a href="{{ url('/app/admin/artikel') }}" class="flex items-center gap-3 px-3 py-3 rounded-xl text-sm font-medium {{ request()->is('app/admin/artikel*') ? 'bg-blue-950/50 text-white relative before:absolute before:left-0 before:top-2 before:bottom-2 before:w-1.5 before:bg-[#FFF18A] before:rounded-r-full shadow-inner' : 'text-blue-100 hover:bg-white/10 hover:text-white' }} transition-all min-h-[44px]">
 <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"></path></svg>
                        Artikel Web
 </a>
 <a href="{{ url('/app/admin/pengaturan') }}" class="flex items-center gap-3 px-3 py-3 rounded-xl text-sm font-medium {{ request()->is('app/admin/pengaturan*') ? 'bg-blue-950/50 text-white relative before:absolute before:left-0 before:top-2 before:bottom-2 before:w-1.5 before:bg-[#FFF18A] before:rounded-r-full shadow-inner' : 'text-blue-100 hover:bg-white/10 hover:text-white' }} transition-all min-h-[44px]">
 <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                        Pengaturan Web
 </a>
 <a href="{{ url('/app/admin/audit-log') }}" class="flex items-center gap-3 px-3 py-3 rounded-xl text-sm font-medium {{ request()->is('app/admin/audit-log*') ? 'bg-blue-950/50 text-white relative before:absolute before:left-0 before:top-2 before:bottom-2 before:w-1.5 before:bg-[#FFF18A] before:rounded-r-full shadow-inner' : 'text-blue-100 hover:bg-white/10 hover:text-white' }} transition-all min-h-[44px]">
 <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                        Audit Log
 </a>
 </div>
 </div>

            @elseif(auth()->user()->role == 'guru')
 <!-- Menu Utama -->
 <div>
 <p class="px-3 text-xs font-semibold text-blue-300 uppercase tracking-wider mb-2">Menu Utama</p>
 <div class="space-y-1">
 <a href="{{ url('/app/dashboard-guru') }}" class="flex items-center gap-3 px-3 py-3 rounded-xl text-sm font-medium {{ request()->is('app/dashboard-guru') ? 'bg-blue-950/50 text-white relative before:absolute before:left-0 before:top-2 before:bottom-2 before:w-1.5 before:bg-[#FFF18A] before:rounded-r-full shadow-inner' : 'text-blue-100 hover:bg-white/10 hover:text-white' }} transition-all min-h-[44px]">
 <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path></svg>
                        Dashboard
 </a>
 </div>
 </div>


 @php $periodeAktifLayout = \App\Models\PeriodeAkademik::aktif(); @endphp
 @if($periodeAktifLayout)
 <p class="px-3 mb-3 text-xs text-blue-200">Tahun Ajaran {{ $periodeAktifLayout->tahun_ajaran }}<br>Semester {{ ucfirst($periodeAktifLayout->semester) }}</p>
 @endif
 <!-- Presensi & Akademik -->
 <div>
 <p class="px-3 text-xs font-semibold text-blue-300 uppercase tracking-wider mb-2">Presensi & Akademik</p>
 <div class="space-y-1">
 <a href="{{ url('/app/absensi') }}" class="flex items-center gap-3 px-3 py-3 rounded-xl text-sm font-medium {{ request()->is('app/absensi') ? 'bg-blue-950/50 text-white relative before:absolute before:left-0 before:top-2 before:bottom-2 before:w-1.5 before:bg-[#FFF18A] before:rounded-r-full shadow-inner' : 'text-blue-100 hover:bg-white/10 hover:text-white' }} transition-all min-h-[44px]">
 <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path></svg>
                        Presensi Kelas
 </a>
 <a href="{{ url('/app/daftar-nilai') }}" class="flex items-center gap-3 px-3 py-3 rounded-xl text-sm font-medium {{ request()->is('app/daftar-nilai*') ? 'bg-blue-950/50 text-white relative before:absolute before:left-0 before:top-2 before:bottom-2 before:w-1.5 before:bg-[#FFF18A] before:rounded-r-full shadow-inner' : 'text-blue-100 hover:bg-white/10 hover:text-white' }} transition-all min-h-[44px]">
 <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                        Daftar Nilai
 </a>
 <a href="{{ url('/app/ujian') }}" class="flex items-center gap-3 px-3 py-3 rounded-xl text-sm font-medium {{ request()->is('app/ujian') || request()->is('app/ujian/*') ? 'bg-blue-950/50 text-white relative before:absolute before:left-0 before:top-2 before:bottom-2 before:w-1.5 before:bg-[#FFF18A] before:rounded-r-full shadow-inner' : 'text-blue-100 hover:bg-white/10 hover:text-white' }} transition-all min-h-[44px]">
 <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path></svg>
                        Ujian Harian
 </a>
 <a href="{{ url('/app/hasil-ujian') }}" class="flex items-center gap-3 px-3 py-3 rounded-xl text-sm font-medium {{ request()->is('app/hasil-ujian*') ? 'bg-blue-950/50 text-white relative before:absolute before:left-0 before:top-2 before:bottom-2 before:w-1.5 before:bg-[#FFF18A] before:rounded-r-full shadow-inner' : 'text-blue-100 hover:bg-white/10 hover:text-white' }} transition-all min-h-[44px]">
 <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                        Hasil & Koreksi Ujian
 </a>
 </div>
 </div>

 <!-- Pembelajaran -->
 <div>
 <p class="px-3 text-xs font-semibold text-blue-300 uppercase tracking-wider mb-2">Tugas &amp; Latihan</p>
 <div class="space-y-1">
 <!-- Dropdown Tugas -->
 <div x-data="{ openTugas: {{ request()->is('app/tugas*') || request()->is('app/latihan-sheet*') ? 'true' : 'false' }} }" class="space-y-1">
 <button @click="openTugas = !openTugas" class="w-full flex items-center justify-between px-3 py-3 rounded-xl text-sm font-medium {{ request()->is('app/tugas*') || request()->is('app/latihan-sheet*') ? 'bg-blue-950/50 text-white relative before:absolute before:left-0 before:top-2 before:bottom-2 before:w-1.5 before:bg-[#FFF18A] before:rounded-r-full shadow-inner' : 'text-blue-100 hover:bg-white/10 hover:text-white' }} transition-all min-h-[44px]">
 <div class="flex items-center gap-3">
 <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path></svg>
                                Tugas Siswa
 </div>
 <svg :class="openTugas ? 'rotate-180' : ''" class="w-4 h-4 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
 </button>
                        
 <!-- Sub menu Tugas -->
 <div x-show="openTugas" x-collapse class="pl-11 pr-3 py-1 space-y-1">
 <a href="{{ url('/app/tugas/kelas') }}" class="flex items-center px-3 py-2 rounded-lg text-sm min-h-[44px] {{ request()->is('app/tugas/kelas*') ? 'text-white bg-white/10 font-semibold' : 'text-blue-200 hover:text-white hover:bg-white/5' }} transition-colors">
                                Tugas Kelas
 </a>
 <a href="{{ url('/app/tugas/individu') }}" class="flex items-center px-3 py-2 rounded-lg text-sm min-h-[44px] {{ request()->is('app/tugas/individu*') ? 'text-white bg-white/10 font-semibold' : 'text-blue-200 hover:text-white hover:bg-white/5' }} transition-colors">
                                Tugas Individu
 </a>
 <a href="{{ url('/app/latihan-sheet-guru') }}" class="flex items-center px-3 py-2 rounded-lg text-sm min-h-[44px] {{ request()->is('app/latihan-sheet*') ? 'text-white bg-white/10 font-semibold' : 'text-blue-200 hover:text-white hover:bg-white/5' }} transition-colors">
                                Latihan Sheet
 </a>
 </div>
 </div>
 </div>
 </div>

 @php $waliSaya = \App\Models\WaliKelas::aktifUntuk((int) auth()->id()); @endphp
 @if($waliSaya)
 <div>
 <div x-data="{ openKelasSaya: {{ request()->is('app/wali-kelas*') || request()->is('app/anak-bermasalah*') ? 'true' : 'false' }} }" class="space-y-1">
 <button @click="openKelasSaya = !openKelasSaya" class="w-full flex items-center justify-between px-3 py-3 rounded-xl text-sm font-medium {{ request()->is('app/wali-kelas*') || request()->is('app/anak-bermasalah*') ? 'bg-blue-950/50 text-white relative before:absolute before:left-0 before:top-2 before:bottom-2 before:w-1.5 before:bg-[#FFF18A] before:rounded-r-full shadow-inner' : 'text-blue-100 hover:bg-white/10 hover:text-white' }} transition-all min-h-[44px]">
 <div class="flex items-center gap-3">
 <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 015-3.87M12 12a4 4 0 100-8 4 4 0 000 8z"/></svg>
                                Kelas Saya
 </div>
 <svg :class="openKelasSaya ? 'rotate-180' : ''" class="w-4 h-4 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
 </button>
 <div x-show="openKelasSaya" x-collapse class="pl-11 pr-3 py-1 space-y-1">
 <a href="{{ url('/app/wali-kelas') }}" class="flex items-center px-3 py-2 rounded-lg text-sm min-h-[44px] {{ request()->is('app/wali-kelas') ? 'text-white bg-white/10 font-semibold' : 'text-blue-200 hover:text-white hover:bg-white/5' }} transition-colors">
                                Presensi Kelas
 </a>
 <a href="{{ url('/app/wali-kelas/laporan') }}" class="flex items-center px-3 py-2 rounded-lg text-sm min-h-[44px] {{ request()->is('app/wali-kelas/laporan*') ? 'text-white bg-white/10 font-semibold' : 'text-blue-200 hover:text-white hover:bg-white/5' }} transition-colors">
                                Laporan Presensi
 </a>
 <a href="{{ url('/app/anak-bermasalah') }}" class="flex items-center px-3 py-2 rounded-lg text-sm min-h-[44px] {{ request()->is('app/anak-bermasalah*') ? 'text-white bg-white/10 font-semibold' : 'text-blue-200 hover:text-white hover:bg-white/5' }} transition-colors">
                                Anak Bermasalah
 </a>
 </div>
 </div>
 </div>
 @endif

 <!-- Laporan -->
 <div>
 <p class="px-3 text-xs font-semibold text-blue-300 uppercase tracking-wider mb-2">Laporan Akademik</p>
 <div class="space-y-1">
 <!-- Dropdown Laporan -->
 <div x-data="{ openLaporan: {{ request()->is('app/rekap-absensi*') || request()->is('app/rekap-jurnal*') || request()->is('app/rekap-nilai*') ? 'true' : 'false' }} }" class="space-y-1">
 <button @click="openLaporan = !openLaporan" class="w-full flex items-center justify-between px-3 py-3 rounded-xl text-sm font-medium {{ request()->is('app/rekap-absensi*') || request()->is('app/rekap-jurnal*') || request()->is('app/rekap-nilai*') ? 'bg-blue-950/50 text-white relative before:absolute before:left-0 before:top-2 before:bottom-2 before:w-1.5 before:bg-[#FFF18A] before:rounded-r-full shadow-inner' : 'text-blue-100 hover:bg-white/10 hover:text-white' }} transition-all min-h-[44px]">
 <div class="flex items-center gap-3">
 <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                Laporan
 </div>
 <svg :class="openLaporan ? 'rotate-180' : ''" class="w-4 h-4 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
 </button>
                        
 <!-- Sub menu Laporan -->
 <div x-show="openLaporan" x-collapse class="pl-11 pr-3 py-1 space-y-1">
 <a href="{{ url('/app/rekap-absensi') }}" class="flex items-center px-3 py-2 rounded-lg text-sm min-h-[44px] {{ request()->is('app/rekap-absensi*') ? 'text-white bg-white/10 font-semibold' : 'text-blue-200 hover:text-white hover:bg-white/5' }} transition-colors">
                                Laporan Presensi
 </a>
 <a href="{{ url('/app/rekap-jurnal') }}" class="flex items-center px-3 py-2 rounded-lg text-sm min-h-[44px] {{ request()->is('app/rekap-jurnal*') ? 'text-white bg-white/10 font-semibold' : 'text-blue-200 hover:text-white hover:bg-white/5' }} transition-colors">
                                Rekap Jurnal Mengajar
 </a>
 <a href="{{ url('/app/rekap-nilai') }}" class="flex items-center px-3 py-2 rounded-lg text-sm min-h-[44px] {{ request()->is('app/rekap-nilai*') ? 'text-white bg-white/10 font-semibold' : 'text-blue-200 hover:text-white hover:bg-white/5' }} transition-colors">
                                Rekap Nilai
 </a>
 </div>
 </div>
 </div>
 </div>

            @elseif(auth()->user()->role == 'siswa')
 <!-- Menu Siswa -->
 <div>
 <p class="px-3 text-xs font-semibold text-blue-300 uppercase tracking-wider mb-2">Menu Siswa</p>
 <div class="space-y-1">
 <a href="{{ url('/app/dashboard-siswa') }}" class="flex items-center gap-3 px-3 py-3 rounded-xl text-sm font-medium {{ request()->is('app/dashboard-siswa') ? 'bg-blue-950/50 text-white relative before:absolute before:left-0 before:top-2 before:bottom-2 before:w-1.5 before:bg-[#FFF18A] before:rounded-r-full shadow-inner' : 'text-blue-100 hover:bg-white/10 hover:text-white' }} transition-all min-h-[44px]">
 <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
                        Dashboard
 </a>
 <a href="{{ url('/app/kehadiran-saya') }}" class="flex items-center gap-3 px-3 py-3 rounded-xl text-sm font-medium {{ request()->is('app/kehadiran-saya*') ? 'bg-blue-950/50 text-white relative before:absolute before:left-0 before:top-2 before:bottom-2 before:w-1.5 before:bg-[#FFF18A] before:rounded-r-full shadow-inner' : 'text-blue-100 hover:bg-white/10 hover:text-white' }} transition-all min-h-[44px]">
 <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path></svg>
                        Kehadiran Saya
 </a>
 <a href="{{ url('/app/ujian-siswa') }}" class="flex items-center gap-3 px-3 py-3 rounded-xl text-sm font-medium {{ request()->is('app/ujian-siswa*') ? 'bg-blue-950/50 text-white relative before:absolute before:left-0 before:top-2 before:bottom-2 before:w-1.5 before:bg-[#FFF18A] before:rounded-r-full shadow-inner' : 'text-blue-100 hover:bg-white/10 hover:text-white' }} transition-all min-h-[44px]">
 <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path></svg>
                        Ujian Harian
 </a>
 <a href="{{ url('/app/tugas-siswa') }}" class="flex items-center gap-3 px-3 py-3 rounded-xl text-sm font-medium {{ request()->is('app/tugas-siswa*') || request()->is('app/materi-siswa*') ? 'bg-blue-950/50 text-white relative before:absolute before:left-0 before:top-2 before:bottom-2 before:w-1.5 before:bg-[#FFF18A] before:rounded-r-full shadow-inner' : 'text-blue-100 hover:bg-white/10 hover:text-white' }} transition-all min-h-[44px]">
 <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path></svg>
                        Materi &amp; Tugas
 </a>
 @if(\App\Models\LatihanSheetPengaturan::menuAktif(auth()->user()->siswa?->kelas_id))
 <a href="{{ url('/app/latihan-sheet') }}" class="flex items-center gap-3 px-3 py-3 rounded-xl text-sm font-medium {{ request()->is('app/latihan-sheet*') ? 'bg-blue-950/50 text-white relative before:absolute before:left-0 before:top-2 before:bottom-2 before:w-1.5 before:bg-[#FFF18A] before:rounded-r-full shadow-inner' : 'text-blue-100 hover:bg-white/10 hover:text-white' }} transition-all min-h-[44px]">
 <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M3 14h18M10 3v18M3 5a2 2 0 012-2h14a2 2 0 012 2v14a2 2 0 01-2 2H5a2 2 0 01-2-2V5z"></path></svg>
                        Latihan Sheet
 </a>
 @endif
 <a href="{{ url('/app/kesan-masukan') }}" class="flex items-center gap-3 px-3 py-3 rounded-xl text-sm font-medium {{ request()->is('app/kesan-masukan*') ? 'bg-blue-950/50 text-white relative before:absolute before:left-0 before:top-2 before:bottom-2 before:w-1.5 before:bg-[#FFF18A] before:rounded-r-full shadow-inner' : 'text-blue-100 hover:bg-white/10 hover:text-white' }} transition-all min-h-[44px]">
 <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"></path></svg>
                        Kesan & Masukan
 </a>
 <a href="{{ url('/app/profil-saya') }}" class="flex items-center gap-3 px-3 py-3 rounded-xl text-sm font-medium {{ request()->is('app/profil-saya*') ? 'bg-blue-950/50 text-white relative before:absolute before:left-0 before:top-2 before:bottom-2 before:w-1.5 before:bg-[#FFF18A] before:rounded-r-full shadow-inner' : 'text-blue-100 hover:bg-white/10 hover:text-white' }} transition-all min-h-[44px]">
 <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                        Akun & Profil
 </a>
 </div>
 </div>
            @endif

 </nav>
 </div>

 <!-- Main Content Wrapper -->
 <div class="flex-1 flex flex-col h-screen overflow-hidden relative w-full lg:w-auto transition-all duration-300">
        
 <!-- Header Atas Navbar -->
 <header class="h-[60px] bg-white border-b border-slate-200 flex items-center justify-between px-4 sm:px-6 flex-shrink-0 shadow-sm z-30 relative">
 <div class="flex items-center gap-2 sm:gap-4 min-w-0">
 <button @click="sidebarOpen = true" aria-label="Buka menu" aria-controls="sidebar-utama" :aria-expanded="sidebarOpen" class="p-2 -ml-2 min-h-[44px] min-w-[44px] rounded-xl text-slate-500 hover:bg-slate-100 lg:hidden {{ auth()->user()->role === 'siswa' ? 'sp-hamburger-siswa' : '' }} focus:outline-none focus:ring-2 focus:ring-blue-500 transition-colors">
 <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path></svg>
 </button>
 <h1 class="text-base sm:text-lg font-bold text-slate-800 tracking-tight truncate min-w-0">@yield('page_title', 'Dashboard')</h1>
 </div>
            
 <div class="flex items-center gap-3">
 <div class="hidden sm:block text-xs font-medium text-slate-500 bg-slate-100 px-3 py-1.5 rounded-full border border-slate-200">
                    {{ \Carbon\Carbon::now()->locale('id')->translatedFormat('d M Y') }}
 </div>
                
 <!-- Dropdown Profile User di Navbar (Pojok Kanan Atas) -->
 <div x-data="{ userMenuOpen: false }" class="relative">
 <button @click="userMenuOpen = !userMenuOpen" @click.outside="userMenuOpen = false" aria-label="Menu akun" aria-haspopup="true" :aria-expanded="userMenuOpen" class="flex min-h-[44px] items-center gap-2 p-1 rounded-full hover:bg-slate-100 transition-colors focus:outline-none focus:ring-2 focus:ring-blue-500/20">
 @php $inisial = collect(explode(' ', trim(Auth::user()->name)))->filter()->take(2)->map(fn($k) => mb_strtoupper(mb_substr($k,0,1)))->implode(''); @endphp
 <span class="relative flex h-9 w-9 shrink-0 items-center justify-center overflow-hidden rounded-full border-2 border-[#A84B0B] bg-[#17663B] text-xs font-extrabold text-white shadow-sm" aria-hidden="true">{{ $inisial }}@if(!empty(Auth::user()->avatar))<img src="{{ Auth::user()->avatar_url }}" class="absolute inset-0 h-full w-full object-cover" alt="" onerror="this.remove()">@endif</span>
 <span class="hidden md:inline-block font-semibold text-slate-700 text-sm truncate max-w-[180px]">{{ Auth::user()->name }}</span>
 <svg class="w-4 h-4 text-slate-500 hidden md:block" fill="none" stroke="currentColor" viewBox="0 0 24 24">
 <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
 </svg>
 </button>

 <!-- Dropdown Menu -->
 <div x-cloak x-show="userMenuOpen" 
                         x-transition:enter="transition ease-out duration-100"
                         x-transition:enter-start="transform opacity-0 scale-95"
                         x-transition:enter-end="transform opacity-100 scale-100"
                         x-transition:leave="transition ease-in duration-75"
                         x-transition:leave-start="transform opacity-100 scale-100"
                         x-transition:leave-end="transform opacity-0 scale-95"
                         class="absolute right-0 mt-2 w-56 bg-white rounded-xl sp-shadow border border-slate-100 py-2 z-50">
                        
 <!-- Profile Header -->
 <div class="px-4 py-3 border-b border-slate-100 bg-slate-50/50">
 <p class="text-sm font-bold text-slate-800 truncate">{{ Auth::user()->name }}</p>
 <span class="inline-block mt-1 px-2 py-0.5 text-[10px] font-semibold text-blue-700 bg-blue-50 rounded-full capitalize">
                                {{ Auth::user()->role ?? 'User' }}
 </span>
 </div>

 <!-- Action Items -->
 <div class="py-1">
                            @if(Auth::user()->role === 'siswa')
 <a href="{{ url('/app/profil-saya') }}" class="w-full flex items-center gap-2 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50 transition-colors text-left">
 <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
 <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
 </svg>
                                Pengaturan Akun
 </a>
                            @endif

 @if(in_array(Auth::user()->role, ['guru', 'admin'], true))
 <a href="{{ route('ganti-password') }}" class="w-full flex items-center gap-2 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50 transition-colors text-left">
 <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
 <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"></path>
 </svg>
                                Ganti Password
 </a>
                            @endif

 <button @click="avatarModalOpen = true; userMenuOpen = false" class="w-full flex items-center gap-2 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50 transition-colors text-left">
 <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
 <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5.121 17.804A13.937 13.937 0 0112 16c2.5 0 4.847.655 6.879 1.804M15 10a3 3 0 11-6 0 3 3 0 016 0zm6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
 </svg>
                                Ganti Foto Profil
 </button>

 <a href="#" onclick="event.preventDefault(); document.getElementById('logout-form').submit();" class="w-full flex items-center gap-2 px-4 py-2 text-sm text-red-600 hover:bg-red-50 transition-colors">
 <svg class="w-4 h-4 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
 <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
 </svg>
                                Logout
 </a>
 </div>
 </div>
 </div>

 <!-- Form Hidden Logout -->
 <form id="logout-form" action="{{ route('logout') }}" method="POST" class="hidden">
                    @csrf
 </form>
 </div>
 </header>

 <!-- Main Scrollable Content -->
 <main id="konten" class="flex-1 overflow-x-hidden overflow-y-auto overscroll-contain px-3 py-4 sm:p-6 lg:p-8 scroll-smooth">
 <div class="max-w-7xl mx-auto {{ auth()->user()->role === 'siswa' ? 'pb-24 lg:pb-16' : 'pb-16' }}">
                @yield('content')
 </div>
 </main>
 </div>
 </div>


 @if(auth()->user()->role === 'siswa')
 <!-- Menu bawah HP khusus siswa -->
 @php
    $latihanAktif = \App\Models\LatihanSheetPengaturan::menuAktif(auth()->user()->siswa?->kelas_id);
    $menuBawah = [
    ['Beranda', url('/app/dashboard-siswa'), request()->is('app/dashboard-siswa'), 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6'],
    ['Materi & Tugas', url('/app/materi-siswa'), request()->is('app/materi-siswa*') || request()->is('app/tugas-siswa*'), 'M12 6.25v11.5m0-11.5C10.5 4.75 8 4 5.5 4H4v13.5h1.5c2.5 0 5 .75 6.5 2.25m0-13.5c1.5-1.5 4-2.25 6.5-2.25H20v13.5h-1.5c-2.5 0-5 .75-6.5 2.25'],
    ['Ujian', url('/app/ujian-siswa'), request()->is('app/ujian-siswa*'), 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'],
    ];
    if ($latihanAktif) {
        $menuBawah[] = ['Latihan', url('/app/latihan-sheet'), request()->is('app/latihan-sheet*'), 'M3 10h18M3 14h18M10 3v18M3 5a2 2 0 012-2h14a2 2 0 012 2v14a2 2 0 01-2 2H5a2 2 0 01-2-2V5z'];
    }
    $menuBawah[] = ['Kehadiran', url('/app/kehadiran-saya'), request()->is('app/kehadiran-saya*'), 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z'];
    $menuBawah[] = ['Profil', url('/app/profil-saya'), request()->is('app/profil-saya*'), 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z'];
@endphp
<nav aria-label="Menu bawah siswa" class="sp-bottom-nav fixed inset-x-0 bottom-0 z-40 grid border-t border-[#CBD8C4] bg-white pb-[env(safe-area-inset-bottom)] lg:hidden" style="grid-template-columns: repeat({{ count($menuBawah) }}, minmax(0, 1fr))">
  <span id="sp-robot-menu" class="sp-robot-menu" aria-hidden="true">@include('partials.robot-kapur', ['kelas' => 'h-9 w-9'])</span>
  @foreach($menuBawah as [$label, $href, $aktif, $ikon])
  <a href="{{ $href }}" @if($aktif) aria-current="page" @endif
     class="flex min-h-[56px] flex-col items-center justify-center gap-0.5 px-1 py-1.5 text-[11px] {{ $aktif ? 'border-t-[3px] border-[#E8C547] font-extrabold text-[#17663B]' : 'border-t-[3px] border-transparent font-semibold text-[#52665A]' }}">
   <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $ikon }}"></path></svg>
   <span>{{ $label }}</span>
  </a>
  @endforeach
 </nav>
 @endif

 <!-- Avatar Upload Modal -->
 <div x-cloak x-show="avatarModalOpen" class="fixed inset-0 z-[100] flex items-center justify-center overflow-y-auto overflow-x-hidden p-4">
 <!-- Backdrop -->
 <div x-show="avatarModalOpen" role="dialog" aria-modal="true" aria-label="Foto profil" 
             x-transition:enter="ease-out duration-300"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="ease-in duration-200"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             @click="avatarModalOpen = false" 
             class="fixed inset-0 bg-black/60 transition-opacity"></div>
        
 <!-- Modal Content -->
 <div x-show="avatarModalOpen" 
             x-transition:enter="ease-out duration-300"
             x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
             x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
             x-transition:leave="ease-in duration-200"
             x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
             x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
             class="relative bg-white rounded-2xl sp-shadow w-full max-w-sm p-6 overflow-hidden transform transition-all text-center">
             
 <!-- Close Button -->
 <button @click="avatarModalOpen = false" class="absolute top-4 right-4 text-slate-400 hover:text-slate-600 transition-colors bg-slate-100 rounded-full p-1">
 <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
 </button>

 <h3 class="text-lg font-bold text-slate-800 mb-1">Ganti Foto Profil</h3>
 <p class="text-xs text-slate-500 mb-6">Personalisasikan akun Anda (Max 2MB)</p>

 <form id="avatarUploadForm" action="{{ url('/app/avatar') }}" method="POST" enctype="multipart/form-data" class="space-y-5">
                @csrf
                
 <div class="relative w-32 h-32 mx-auto group">
 <div class="w-full h-full rounded-full border-4 border-slate-100 shadow-md overflow-hidden bg-slate-100 text-slate-300 flex items-center justify-center bg-cover bg-center" @if(!empty(auth()->user()->avatar)) style="background-image: url('{{ auth()->user()->avatar_url }}')" @endif>
 </div>
                    
 <label class="absolute inset-0 w-full h-full bg-black/50 rounded-full flex flex-col items-center justify-center text-white opacity-0 group-hover:opacity-100 cursor-pointer transition-opacity">
 <svg class="w-6 h-6 mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
 <span class="text-xs font-bold" id="avatarUploadText">Pilih Foto</span>
 <input type="file" id="avatarFileInput" name="avatar" class="hidden" accept=".jpg,.jpeg,.png,.webp" required onchange="handleAvatarUpload(this)">
 </label>
 </div>

 <p class="text-[10px] text-slate-400">Pilih file foto dari perangkat Anda untuk langsung mengganti foto profil.</p>
 </form>
 </div>
 </div>

 <script>
    function handleAvatarUpload(input) {
        if (!input.files || !input.files[0]) return;
        const file = input.files[0];
        const textLabel = document.getElementById('avatarUploadText');

        if (!file.type.match(/^image\/(jpeg|png|jpg|webp)$/)) {
            alert('Format file tidak didukung. Gunakan format JPG, PNG, atau WebP.');
            input.value = '';
            return;
        }

        if (textLabel) textLabel.innerText = 'Mengompres...';

        const sendCompressedBlob = (blob) => {
            if (textLabel) textLabel.innerText = 'Menyimpan...';

            const formData = new FormData();
            formData.append('_token', '{{ csrf_token() }}');
            formData.append('avatar', blob, 'avatar.jpg');

            fetch('{{ url("/app/avatar") }}', {
                method: 'POST',
                headers: { 
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    if (textLabel) textLabel.innerText = 'Berhasil!';
                    setTimeout(() => {
                        window.location.reload();
                    }, 500);
                } else {
                    alert(data.message || 'Gagal menyimpan foto profil.');
                    if (textLabel) textLabel.innerText = 'Pilih Foto';
                    input.value = '';
                }
            })
            .catch(err => {
                // Fallback reload jika respon redirect
                window.location.reload();
            });
        };

        // Micro-Square Compression: 150x150px (hanya ~10KB - 15KB)
        const reader = new FileReader();
        reader.onload = function(e) {
            const img = new Image();
            img.onload = function() {
                try {
                    const canvas = document.createElement('canvas');
                    const targetSize = 150;
                    canvas.width = targetSize;
                    canvas.height = targetSize;
                    const ctx = canvas.getContext('2d');

                    // Center Crop square
                    let srcX = 0, srcY = 0, srcSize = Math.min(img.width, img.height);
                    if (img.width > img.height) {
                        srcX = (img.width - img.height) / 2;
                    } else {
                        srcY = (img.height - img.width) / 2;
                    }

                    ctx.drawImage(img, srcX, srcY, srcSize, srcSize, 0, 0, targetSize, targetSize);

                    canvas.toBlob(function(blob) {
                        if (blob && blob.size > 0) {
                            sendCompressedBlob(blob);
                        } else {
                            alert('Gagal memproses gambar. Silakan coba lagi.');
                            if (textLabel) textLabel.innerText = 'Pilih Foto';
                            input.value = '';
                        }
                    }, 'image/jpeg', 0.85);
                } catch (err) {
                    alert('Gagal memproses gambar di browser.');
                    if (textLabel) textLabel.innerText = 'Pilih Foto';
                    input.value = '';
                }
            };
            img.onerror = function() {
                alert('File yang dipilih bukan gambar yang valid.');
                if (textLabel) textLabel.innerText = 'Pilih Foto';
                input.value = '';
            };
            img.src = e.target.result;
        };
        reader.onerror = function() {
            alert('Gagal membaca file dari perangkat.');
            if (textLabel) textLabel.innerText = 'Pilih Foto';
            input.value = '';
        };
        reader.readAsDataURL(file);
    }
 </script>

<script>
// Tombol lihat/sembunyikan kata sandi untuk semua kolom password.
(function () {
    var mata = '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>';
    var mataCoret = '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.4 10.4 0 0 1 12 5c6.5 0 10 7 10 7a13.2 13.2 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.5 13.5 0 0 0 2 12s3.5 7 10 7a9.7 9.7 0 0 0 5.39-1.61"/><line x1="2" y1="2" x2="22" y2="22"/></svg>';
    function pasang(input) {
        if (input.dataset.tombolMata) return;
        input.dataset.tombolMata = '1';
        var bungkus = document.createElement('span');
        bungkus.style.cssText = 'position:relative;display:block;width:100%';
        input.parentNode.insertBefore(bungkus, input);
        bungkus.appendChild(input);
        input.style.paddingRight = '2.75rem';
        var tombol = document.createElement('button');
        tombol.type = 'button';
        tombol.innerHTML = mata;
        tombol.title = 'Lihat kata sandi';
        tombol.setAttribute('aria-label', 'Lihat kata sandi');
        tombol.style.cssText = 'position:absolute;right:0.35rem;top:50%;transform:translateY(-50%);display:flex;align-items:center;justify-content:center;width:2.25rem;height:2.25rem;border:0;background:transparent;color:#64748b;cursor:pointer;padding:0';
        tombol.addEventListener('click', function () {
            var terlihat = input.type === 'text';
            input.type = terlihat ? 'password' : 'text';
            tombol.innerHTML = terlihat ? mata : mataCoret;
            tombol.title = terlihat ? 'Lihat kata sandi' : 'Sembunyikan kata sandi';
            tombol.setAttribute('aria-label', tombol.title);
            input.focus();
        });
        bungkus.appendChild(tombol);
    }
    function pindai() {
        document.querySelectorAll('input[type="password"]').forEach(pasang);
    }
    pindai();
    /* Hanya pindai bila simpul baru benar-benar memuat kolom password,
       agar perubahan DOM lain (animasi, ketikan) tidak memicu pindaian
       seluruh halaman berulang-ulang. */
    var terjadwal = false;
    new MutationObserver(function (mutasi) {
        if (terjadwal) return;
        var perlu = mutasi.some(function (m) {
            return Array.prototype.some.call(m.addedNodes, function (n) {
                return n.nodeType === 1 && (n.matches('input[type="password"]') ||
                    (n.querySelector && n.querySelector('input[type="password"]')));
            });
        });
        if (!perlu) return;
        terjadwal = true;
        setTimeout(function () { terjadwal = false; pindai(); }, 50);
    }).observe(document.body, { childList: true, subtree: true });
})();
</script>
<script>
// Pengunci fokus modal (audit butir 41): Tab berputar di dalam dialog
// yang sedang tampil (aria-modal), Escape menutup lewat tombol tutup
// pertama bila ada.
document.addEventListener('keydown', function (e) {
    var dialog = Array.prototype.slice.call(document.querySelectorAll('[aria-modal="true"]'))
        .filter(function (d) { return d.offsetParent !== null; }).pop();
    if (!dialog) return;
    if (e.key === 'Escape') {
        var tutup = dialog.querySelector('[aria-label="Tutup"], [aria-label="Tutup menu"]');
        if (tutup) tutup.click();
        return;
    }
    if (e.key !== 'Tab') return;
    var fokus = Array.prototype.slice.call(dialog.querySelectorAll(
        'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'))
        .filter(function (el) { return el.offsetParent !== null; });
    if (!fokus.length) return;
    var pertama = fokus[0], terakhir = fokus[fokus.length - 1];
    if (e.shiftKey && document.activeElement === pertama) { e.preventDefault(); terakhir.focus(); }
    else if (!e.shiftKey && document.activeElement === terakhir) { e.preventDefault(); pertama.focus(); }
});
</script>
@if(auth()->user()->role === 'siswa')
@include('partials.animasi-siswa')
@endif
</body>
</html>
