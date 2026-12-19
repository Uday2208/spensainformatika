<!DOCTYPE html>
<html lang="id">
<head>
 <meta charset="UTF-8">
 <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
 <title>@yield('title', ($app_settings['app_name'] ?? 'SPENSA') . ' | Portal Edukasi & Akademik')</title>
 <meta name="description" content="@yield('meta_description', 'Portal pembelajaran Informatika ' . ($app_settings['app_name'] ?? 'SPENSA') . ': kabar kelas, materi, tugas, dan ujian dalam satu tempat.')">
 <link rel="canonical" href="{{ url()->current() }}">
 <meta property="og:type" content="website">
 <meta property="og:site_name" content="{{ $app_settings['app_name'] ?? 'SPENSA' }} {{ $app_settings['app_subname'] ?? 'Informatika' }}">
 <meta property="og:title" content="@yield('title', ($app_settings['app_name'] ?? 'SPENSA') . ' | Portal Edukasi & Akademik')">
 <meta property="og:description" content="@yield('meta_description', 'Portal pembelajaran Informatika: kabar kelas, materi, tugas, dan ujian dalam satu tempat.')">
 <meta property="og:url" content="{{ url()->current() }}">
 <meta name="twitter:card" content="summary">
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
 <!-- Alpine.js (CDN) -->
 <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.1/dist/cdn.min.js" integrity="sha384-l8f0VcPi/M1iHPv8egOnY/15TDwqgbOR1anMIJWvU6nLRgZVLTLSaNqi/TOoT5Fh" crossorigin="anonymous"></script>
    @include('partials.design-system')
</head>
<body class="text-slate-800 antialiased flex flex-col min-h-screen">
 <a href="#konten" class="sp-skip">Lewati ke konten</a>

 <!-- Navigation -->
 <nav x-data="{ open: false }" class="bg-[#FFFBE8] fixed w-full z-50 border-b-2 border-[#17663B]">
 <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
 <div class="flex justify-between h-16 items-center">
 <div class="flex items-center min-w-0">
 <a href="{{ url('/') }}" class="flex items-center gap-3 group min-w-0 min-h-[44px]">
                        @if(!empty($app_settings['app_logo']))
 <div class="w-9 h-9 rounded-xl overflow-hidden bg-white shadow-sm border border-slate-100 flex-shrink-0 flex items-center justify-center p-0.5">
                                @if(str_starts_with($app_settings['app_logo'], 'data:image'))
 <img src="{{ $app_settings['app_logo'] }}" class="w-full h-full object-contain" alt="Logo">
                                @else
 <img src="{{ asset('uploads/logo/' . $app_settings['app_logo']) }}" class="w-full h-full object-contain" alt="Logo" onerror="this.style.display='none'">
                                @endif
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
 <span class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">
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
 <button @click="open = !open" aria-label="Menu" class="text-slate-600 hover:text-brand focus:outline-none p-2 min-w-[44px] min-h-[44px] flex items-center justify-center">
 <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
 <path x-show="!open" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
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
</body>
</html>
