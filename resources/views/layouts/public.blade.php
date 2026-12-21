<!DOCTYPE html>
<html lang="id">
<head>
 <meta charset="UTF-8">
 <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
 <title>@yield('title', ($app_settings['app_name'] ?? 'SPENSA') . ' | Portal Edukasi & Akademik')</title>
 <meta name="description" content="@yield('meta_description', 'Portal pembelajaran Informatika ' . ($app_settings['app_name'] ?? 'SPENSA') . ': kabar kelas, materi, tugas, dan ujian dalam satu tempat.')">
 <link rel="canonical" href="{{ str_replace('https://spensainformatika.vercel.app', 'https://www.spensainformatika.web.id', url()->current()) }}">
 <meta property="og:type" content="website">
 <meta property="og:site_name" content="{{ $app_settings['app_name'] ?? 'SPENSA' }} {{ $app_settings['app_subname'] ?? 'Informatika' }}">
 <meta property="og:title" content="@yield('title', ($app_settings['app_name'] ?? 'SPENSA') . ' | Portal Edukasi & Akademik')">
 <meta property="og:description" content="@yield('meta_description', 'Portal pembelajaran Informatika: kabar kelas, materi, tugas, dan ujian dalam satu tempat.')">
 <meta property="og:url" content="{{ str_replace('https://spensainformatika.vercel.app', 'https://www.spensainformatika.web.id', url()->current()) }}">
 <meta property="og:image" content="{{ !empty($app_settings['app_logo']) ? \App\Services\FileStorageService::url($app_settings['app_logo'], 'logo') : asset('favicon.svg') }}">
 <meta name="twitter:card" content="summary">
 <!-- Favicon -->
    @if(!empty($app_settings['app_logo']))
        <link rel="icon" type="image/png" href="{{ \App\Services\FileStorageService::url($app_settings['app_logo'], 'logo') }}">
    @else
 <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @endif
 @include('partials.pwa-head')
 @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('partials.design-system')
</head>
<body class="text-slate-800 antialiased flex flex-col min-h-screen">
 <a href="#konten" class="sp-skip">Lewati ke konten</a>
 <div id="sp-nav-bilah" aria-hidden="true"></div>
 <div id="sp-nav-pil" role="status" aria-live="polite"><span class="sp-nav-pil-robot" aria-hidden="true"></span>Memuat…</div>

 <!-- Navigation -->
 <nav x-data="navPublic" class="bg-[#FFFBE8] fixed w-full z-50 border-b-2 border-[#17663B]">
 <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
 <div class="flex justify-between h-16 items-center">
 <div class="flex items-center min-w-0">
 <a href="{{ url('/') }}" class="flex items-center gap-3 group min-w-0 min-h-[44px]">
                        @if(!empty($app_settings['app_logo']))
 <div class="w-9 h-9 rounded-xl overflow-hidden bg-white shadow-sm border border-slate-100 flex-shrink-0 flex items-center justify-center p-0.5">
                                <img src="{{ \App\Services\FileStorageService::url($app_settings['app_logo'], 'logo') }}" class="w-full h-full object-contain" alt="Logo" data-img-error="hide">
 </div>
                        @else
 <div class="w-9 h-9 bg-[#17663B] flex items-center justify-center text-white font-extrabold text-lg flex-shrink-0">
                                {{ substr($app_settings['app_name'] ?? 'S', 0, 1) }}
 </div>
                        @endif
 <div class="flex flex-col">
 <span class="text-base sm:text-lg font-extrabold tracking-tight text-slate-900 leading-tight group-hover:text-brand transition-colors truncate">
                                {{ $app_settings['app_name'] ?? 'SPENSA' }}
 </span>
 <span class="text-[12px] font-bold text-slate-400 uppercase tracking-widest">
                                {{ $app_settings['app_subname'] ?? 'Informatika' }}
 </span>
 </div>
 </a>
 </div>
 <!-- Desktop Menu -->
 <div class="hidden md:flex space-x-8 items-center">
 <a href="{{ url('/login') }}" class="sp-btn">Masuk Sistem</a>
 </div>
 <!-- Mobile menu button -->
 <div class="md:hidden flex items-center">
 <button @click="toggle" aria-label="Menu" aria-haspopup="true" :aria-expanded="open" class="text-slate-600 hover:text-brand focus:outline-none p-2 min-w-[44px] min-h-[44px] flex items-center justify-center">
 <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
 <path x-show="tertutup" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
 <path x-show="open" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
 </svg>
 </button>
 </div>
 </div>
 </div>
 <!-- Mobile Menu -->
 <div x-show="open" x-transition class="md:hidden bg-white border-b border-slate-200">
 <div class="px-4 pt-2 pb-4 space-y-2">
 <a href="{{ url('/login') }}" class="sp-btn w-full justify-center">Masuk Sistem</a>
 </div>
 </div>
 </nav>

 <!-- Main Content -->
 <main id="konten" class="flex-grow pt-16">
        @yield('content')
 </main>

 <!-- Footer -->
 <footer class="bg-dark text-white">
 <div class="h-1 bg-[#A84B0B]"></div>
 <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 flex flex-col sm:flex-row sm:items-end justify-between gap-6">
 <div>
 <p class="sp-serif text-xl font-bold">{{ $app_settings['app_name'] ?? 'SPENSA' }}{{ !empty($app_settings['app_subname']) ? ' ' . $app_settings['app_subname'] : '' }}</p>
 <p class="text-slate-300 text-sm mt-1 max-w-md">Portal pembelajaran Informatika: kabar kelas, materi, tugas, dan ujian dalam satu tempat.</p>
 </div>
 <div class="text-sm text-slate-300 sm:text-right">
 <p>&copy; {{ date('Y') }} {{ $app_settings['app_name'] ?? 'SPENSA' }}. Hak cipta dilindungi.</p>
 </div>
 </div>
 </footer>
</body>
</html>
