@extends('layouts.app')
@section('title', 'Pengaturan Aplikasi')
@section('page_title', 'Pengaturan Aplikasi')

@section('content')
<div class="space-y-6">

    {{-- Banner Header --}}
    <div class="sp-banner relative overflow-hidden   rounded-2xl p-5 text-white">
        <div class="absolute inset-0 opacity-10 pointer-events-none">
            <div class="absolute -bottom-10 left-20 w-40 h-40 bg-blue-400 rounded-full blur-xl"></div>
        </div>
        <div class="relative flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 bg-blue-500/30 border border-blue-400/30 rounded-2xl flex items-center justify-center shadow-inner flex-shrink-0 text-white">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                    </svg>
                </div>
                <div>
                    <h2 class="text-xl font-bold tracking-tight">Pengaturan & Konfigurasi Sistem</h2>
                    <p class="text-blue-200 text-xs sm:text-sm mt-0.5">Kelola identitas website, standar nilai akademik KKM, dan konfigurasi komentar</p>
                </div>
            </div>
            <div class="hidden sm:flex items-center gap-2 px-3 py-1.5 bg-white/10 border border-white/10 rounded-xl text-xs text-blue-100 font-medium">
                <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                Admin Master Settings
            </div>
        </div>
    </div>

    {{-- Flash Messages --}}
    @if(session('success'))
    <div class="flex items-center gap-3 bg-emerald-50 border border-emerald-200 text-emerald-800 p-4 rounded-2xl shadow-sm transition-all">
        <div class="w-8 h-8 bg-emerald-500 rounded-xl flex items-center justify-center flex-shrink-0 text-white font-bold shadow-sm">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path>
            </svg>
        </div>
        <div class="flex-1">
            <p class="font-bold text-sm text-emerald-900">Berhasil!</p>
            <p class="text-xs text-emerald-700 mt-0.5">{{ session('success') }}</p>
        </div>
    </div>
    @endif

    @if($errors->any())
    <div class="flex items-start gap-3 bg-rose-50 border border-rose-200 text-rose-800 p-4 rounded-2xl shadow-sm transition-all">
        <div class="w-8 h-8 bg-rose-500 rounded-xl flex items-center justify-center flex-shrink-0 text-white font-bold shadow-sm mt-0.5">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"></path>
            </svg>
        </div>
        <div class="flex-1">
            <strong class="block text-sm font-bold text-rose-900">Terjadi Kesalahan Input:</strong>
            <ul class="list-disc ml-4 text-xs text-rose-700 mt-1 space-y-0.5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    </div>
    @endif

    {{-- Main Grid Content --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        {{-- CARD 1: IDENTITAS APLIKASI --}}
        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden flex flex-col justify-between">
            <div>
                {{-- Card Header --}}
                <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 bg-blue-50 text-blue-600 rounded-xl flex items-center justify-center font-bold">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                            </svg>
                        </div>
                        <div>
                            <h3 class="font-bold text-slate-800 text-base leading-tight">Identitas Aplikasi</h3>
                            <p class="text-xs text-slate-500 mt-0.5">Konfigurasi nama sekolah, branding, dan logo utama aplikasi</p>
                        </div>
                    </div>
                    <span class="text-xs font-semibold px-2.5 py-1 bg-blue-50 text-blue-700 rounded-lg flex-shrink-0">Branding</span>
                </div>

                {{-- Form Identitas --}}
                <form id="form-identitas" action="{{ route('admin.pengaturan.store') }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-6"
                      x-data="{
                          logoPreview: '{{ !empty($settings['app_logo']) ? \App\Services\FileStorageService::url($settings['app_logo'], 'logo') : '' }}',
                          handleLogoPreview(e) {
                              const file = e.target.files[0];
                              if (file) {
                                  const reader = new FileReader();
                                  reader.onload = (event) => {
                                      this.logoPreview = event.target.result;
                                  };
                                  reader.readAsDataURL(file);
                              }
                          }
                      }">
                    @csrf

                    {{-- Logo Upload Section with Live Preview --}}
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Logo Sekolah / Institusi</label>
                        <div class="flex flex-col sm:flex-row items-start sm:items-center gap-5 p-4 bg-slate-50 border border-slate-200 rounded-2xl">
                            <div class="flex-shrink-0">
                                <template x-if="logoPreview">
                                    <div class="w-20 h-20 rounded-xl overflow-hidden bg-white shadow-sm border border-slate-200 flex items-center justify-center p-1.5 relative group">
                                        <img :src="logoPreview" class="w-full h-full object-contain" alt="Logo Preview">
                                    </div>
                                </template>
                                <template x-if="!logoPreview">
                                    <div class="w-20 h-20 bg-blue-100 text-blue-600 rounded-xl flex flex-col items-center justify-center border border-blue-200 shadow-sm text-center p-2">
                                        <svg class="w-8 h-8 opacity-80" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                        </svg>
                                        <span class="text-[10px] font-semibold mt-1">No Logo</span>
                                    </div>
                                </template>
                            </div>
                            <div class="flex-1 min-w-0">
                                <input type="file" name="app_logo" accept=".png,.jpg,.jpeg" @change="handleLogoPreview($event)" class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-blue-600 file:text-white hover:file:bg-blue-700 file:cursor-pointer border border-slate-200 rounded-xl p-1 bg-white focus:outline-none mb-2 transition-all">
                                <p class="text-[11px] text-slate-500 leading-relaxed">
                                    Format gambar yang didukung: <span class="font-semibold text-slate-700">PNG, JPG, JPEG</span>. Disarankan rasio 1:1 transparan dengan ukuran maksimal 2MB.
                                </p>
                                @error('app_logo')
                                <p class="mt-2 bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold p-3 rounded-xl">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </div>

                    {{-- Nama & Subnama --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <div>
                            <label for="f-app-name" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                                Judul / Nama Singkat <span class="text-rose-500">*</span>
                            </label>
                            <input id="f-app-name" type="text" 
                                   name="app_name" 
                                   value="{{ old('app_name', $settings['app_name'] ?? '') }}" 
                                   required 
                                   placeholder="Contoh: SPENSA" 
                                   class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all font-medium">
                            <p class="text-[11px] text-slate-400 mt-1.5">Ditampilkan pada judul header navbar dan tab browser.</p>
                        </div>

                        <div>
                            <label for="f-app-subname" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                                Sub Judul / Keterangan
                            </label>
                            <input id="f-app-subname" type="text" 
                                   name="app_subname" 
                                   value="{{ old('app_subname', $settings['app_subname'] ?? '') }}" 
                                   placeholder="Contoh: Presensi Digital" 
                                   class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all font-medium">
                            <p class="text-[11px] text-slate-400 mt-1.5">Ditampilkan di bawah judul utama pada bilah navigasi.</p>
                        </div>
                    </div>
                </form>
            </div>

            {{-- Card Footer --}}
            <div class="px-6 py-4 bg-slate-50/80 border-t border-slate-100 flex items-center justify-end rounded-b-2xl">
                <button type="submit" form="form-identitas" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold rounded-xl shadow-md shadow-blue-500/20 hover:shadow-lg transition-all active:scale-[0.98]">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path>
                    </svg>
                    Simpan Pengaturan
                </button>
            </div>
        </div>

        {{-- RIGHT COLUMN: KKM & KOMENTAR --}}
        <div class="space-y-6">

            {{-- CARD 2: PENGATURAN AKADEMIK --}}
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden flex flex-col justify-between">
                <div>
                    {{-- Card Header --}}
                    <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 bg-amber-50 text-amber-600 rounded-xl flex items-center justify-center font-bold">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5z"></path>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"></path>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5zm0 0v6"></path>
                                </svg>
                            </div>
                            <div>
                                <h3 class="font-bold text-slate-800 text-base leading-tight">Pengaturan Akademik</h3>
                                <p class="text-xs text-slate-500 mt-0.5">Standar ketuntasan minimal nilai siswa</p>
                            </div>
                        </div>
                        <span class="text-xs font-semibold px-2.5 py-1 bg-amber-50 text-amber-700 rounded-lg">KKM</span>
                    </div>

                    {{-- Form KKM --}}
                    <form id="form-kkm" action="{{ route('admin.setting-kkm') }}" method="POST" class="p-6 space-y-4">
                        @csrf
                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                                Nilai KKM Acuan (0 - 100) <span class="text-rose-500">*</span>
                            </label>
                            <div class="relative">
                                <input type="number" 
                                       name="kkm_nilai" 
                                       min="0" 
                                       max="100" 
                                       step="any"
                                       value="{{ old('kkm_nilai', $settings['kkm_nilai'] ?? 75) }}" 
                                       required 
                                       placeholder="75" 
                                       class="w-full pl-4 pr-12 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-amber-500/20 focus:border-amber-500 transition-all font-semibold">
                                <div class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none text-xs font-bold text-slate-400">
                                    PTS/PAS
                                </div>
                            </div>
                            <p class="text-[11px] text-slate-400 mt-1.5 leading-relaxed">
                                Nilai ini digunakan sebagai batas nilai tuntas siswa pada rekap nilai dan hasil ujian harian.
                            </p>
                        </div>
                    </form>
                </div>

                {{-- Card Footer --}}
                <div class="px-6 py-4 bg-slate-50/80 border-t border-slate-100 flex items-center justify-end rounded-b-2xl">
                    <button type="submit" form="form-kkm" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-5 py-2.5 bg-amber-500 hover:bg-amber-600 text-white text-sm font-bold rounded-xl shadow-md shadow-amber-500/20 hover:shadow-lg transition-all active:scale-[0.98]">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path>
                        </svg>
                        Simpan KKM
                    </button>
                </div>
            </div>

            {{-- CARD 3: PENGATURAN KOMENTAR --}}
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden flex flex-col justify-between">
                <div>
                    {{-- Card Header --}}
                    <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 bg-violet-50 text-violet-600 rounded-xl flex items-center justify-center font-bold">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"></path>
                                </svg>
                            </div>
                            <div>
                                <h3 class="font-bold text-slate-800 text-base leading-tight">Pengaturan Komentar</h3>
                                <p class="text-xs text-slate-500 mt-0.5">Limit testimoni siswa di homepage</p>
                            </div>
                        </div>
                        <span class="text-xs font-semibold px-2.5 py-1 bg-violet-50 text-violet-700 rounded-lg">Homepage</span>
                    </div>

                    {{-- Form Komentar --}}
                    <form id="form-komentar" action="{{ route('admin.setting-komentar') }}" method="POST" class="p-6 space-y-4">
                        @csrf
                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                                Limit Komentar Homepage (1 - 500) <span class="text-rose-500">*</span>
                            </label>
                            <div class="relative">
                                <input type="number" 
                                       name="komentar_homepage_limit" 
                                       min="1" 
                                       max="500" 
                                       value="{{ old('komentar_homepage_limit', $settings['komentar_homepage_limit'] ?? 50) }}" 
                                       required 
                                       placeholder="50" 
                                       class="w-full pl-4 pr-16 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-violet-500/20 focus:border-violet-500 transition-all font-semibold">
                                <div class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none text-xs font-bold text-slate-400">
                                    Item
                                </div>
                            </div>
                            <p class="text-[11px] text-slate-400 mt-1.5 leading-relaxed">
                                Jumlah maksimal testimoni / kesan siswa yang diputar pada slider halaman beranda utama.
                            </p>
                        </div>
                    </form>
                </div>

                {{-- Card Footer --}}
                <div class="px-6 py-4 bg-slate-50/80 border-t border-slate-100 flex items-center justify-end rounded-b-2xl">
                    <button type="submit" form="form-komentar" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-5 py-2.5 bg-violet-600 hover:bg-violet-700 text-white text-sm font-bold rounded-xl shadow-md shadow-violet-500/20 hover:shadow-lg transition-all active:scale-[0.98]">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path>
                        </svg>
                        Simpan
                    </button>
                </div>
            </div>

        </div>

    </div>


    {{-- CARD KOREKSI ESSAY AI --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between">
            <div>
                <h3 class="font-bold text-slate-800 text-base">Koreksi Essay AI (Gemini)</h3>
                <p class="text-xs text-slate-500 mt-0.5">Yang dikirim ke AI hanya pertanyaan, kunci jawaban guru, dan teks jawaban essay — <strong>tanpa nama dan NISN siswa</strong>. Skor AI wajib diterima guru sebelum menjadi nilai. Kebijakan lengkap: <code>docs/KOREKSI-AI.md</code> di repo.</p>
                <p class="text-xs text-slate-500 mt-0.5">Model gratis <strong>gemini-3.5-flash-lite</strong>. Ambil API key gratis di Google AI Studio (aistudio.google.com &rarr; Get API key), tempel di sini. Key disimpan terenkripsi, tidak pernah ditampilkan lagi, dan kartu ini satu-satunya sumber API key (environment tidak dipakai). Mengganti key langsung berlaku dan tercatat di audit.</p>
            </div>
            <span class="text-xs font-semibold px-2.5 py-1 rounded-lg {{ ($ai_key_terisi ?? false) ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">{{ ($ai_key_terisi ?? false) ? 'Key terisi — aktif' : 'Key belum diisi' }}</span>
        </div>
        <form action="{{ route('admin.setting-ai') }}" method="POST" class="p-6 space-y-4">
            @csrf
            <div>
                <label for="f-gemini-api-key" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">API Key Gemini</label>
                <input id="f-gemini-api-key" type="password" name="gemini_api_key" autocomplete="off" placeholder="{{ ($ai_key_terisi ?? false) ? 'Sudah terisi — isi hanya bila ingin mengganti' : 'Tempel API key di sini' }}" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500">
                @error('gemini_api_key')<p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>@enderror
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <button type="submit" class="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold rounded-xl">Simpan Key</button>
                @if($ai_key_terisi ?? false)
                <label class="text-xs text-slate-500 flex items-center gap-2"><input type="checkbox" name="hapus_gemini_api_key" value="1"> Hapus key tersimpan</label>
                @endif
            </div>
        </form>
    </div>

    {{-- CARD PERIODE AKADEMIK --}}
    <div id="tahun-ajaran" class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-6 py-5 border-b border-slate-100">
            <h3 class="font-bold text-slate-800 text-base">Object Storage Gambar (Cloudinary)</h3>
            <p class="text-xs text-slate-500 mt-1">Status: <strong>{{ ($cloudinary_terkonfigurasi ?? false) ? 'terkonfigurasi' : 'belum terkonfigurasi (gambar baru memakai fallback data URI)' }}</strong>. Sisa gambar base64 lama di database: <strong>{{ $gambar_base64_sisa ?? 0 }}</strong>.</p>
            @error('cloudinary')<p class="mt-2 text-xs font-semibold text-rose-600">{{ $message }}</p>@enderror
            <form action="{{ route('admin.migrasi-gambar-cloudinary') }}" method="POST" class="mt-3">
                @csrf
                <button type="submit" class="inline-flex min-h-[44px] items-center px-4 py-2 bg-[#17663B] text-white text-sm font-bold rounded-xl">Pindahkan Gambar Lama ke Cloudinary</button>
                <p class="text-xs text-slate-500 mt-2">Bertahap 20 gambar per klik; gambar lama hanya diganti setelah upload terkonfirmasi. Bila env belum diisi, isi CLOUDINARY_CLOUD_NAME, CLOUDINARY_API_KEY, CLOUDINARY_API_SECRET di Vercel lalu redeploy.</p>
            </form>
            <h3 class="font-bold text-slate-800 text-base mt-6">Tahun Ajaran &amp; Semester</h3>
            <form action="{{ route('admin.backup-database') }}" method="POST" class="mt-3 flex flex-wrap items-end gap-2">
                @csrf
                <div>
                    <label for="backup_password" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Password Admin (konfirmasi backup)</label>
                    <input id="backup_password" type="password" name="password" autocomplete="current-password" required placeholder="Password admin Anda" class="px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500">
                </div>
                <button type="submit" class="inline-flex min-h-[44px] items-center px-4 py-2 bg-[#17663B] text-white text-sm font-bold rounded-xl">Unduh Backup Database Terenkripsi</button>
                @error('password')<p class="w-full text-xs text-rose-600">{{ $message }}</p>@enderror
                @error('backup')<p class="w-full text-xs text-rose-600">{{ $message }}</p>@enderror
                <p class="w-full text-xs text-slate-500">File hasil unduhan terenkripsi (.json.gz.enc) dan hanya bisa dibuka dengan APP_KEY aplikasi. Simpan di luar server; cara membuka ada di docs/BACKUP-RESTORE.md.</p>
            </form>
            <p class="text-xs text-slate-500 mt-0.5">Periode aktif sekarang: <strong>{{ $periode_aktif?->label() ?? '-' }}</strong>. Presensi, nilai, jurnal, dan ujian baru tercatat di periode aktif. Mengganti periode tidak memindah data lama.</p>
        </div>
        @if($pembaruan_perlu ?? !($periode_tabel_ada ?? true))
        <div class="mx-6 mt-6 bg-amber-50 border border-amber-200 text-amber-900 p-4 rounded-2xl">
            <p class="font-bold text-sm">Database belum diperbarui</p>
            <p class="text-xs mt-1 leading-relaxed">Kode terbaru sudah terpasang, tetapi pembaruan database belum selesai. Tekan tombol di bawah untuk menyiapkan tahun ajaran, semester, dan kolom NISN siswa. Username dan password login siswa menjadi NISN; penyamaan password berjalan bertahap per klik agar tidak timeout.@if(($sisa_password_nisn ?? 0) > 0) Masih tersisa <strong>{{ $sisa_password_nisn }} siswa</strong> yang passwordnya belum disamakan — tekan tombol lagi untuk melanjutkan.@endif</p>
            @error('pembaruan')
            <p class="mt-3 bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold p-3 rounded-xl">{{ $message }}</p>
            @enderror
            {{-- Konfirmasi dua klik inline, BUKAN confirm() native: dialog
                 native yang ditutup/ditolak otomatis membatalkan submit
                 tanpa umpan balik, tombol terasa tidak bereaksi. --}}
            <form id="form-pembaruan-database" action="{{ route('admin.pembaruan-database') }}" method="POST" class="mt-3">
                @csrf
                <button type="submit" id="btn-pembaruan-database" class="w-full sm:w-auto px-5 py-2.5 bg-amber-500 hover:bg-amber-600 text-white text-sm font-bold rounded-xl">Jalankan Pembaruan Database</button>
                <p id="hint-pembaruan-database" class="hidden text-xs font-semibold text-amber-900 mt-2">Klik sekali lagi untuk menjalankan. Tabel tahun ajaran dan semester dibuat; data lama tidak dihapus.</p>
            </form>
            <script>
            (function () {
                var form = document.getElementById('form-pembaruan-database');
                var btn = document.getElementById('btn-pembaruan-database');
                var hint = document.getElementById('hint-pembaruan-database');
                var armed = false, sent = false;
                form.addEventListener('submit', function (e) {
                    if (sent) { e.preventDefault(); return; }
                    if (!armed) {
                        e.preventDefault();
                        armed = true;
                        btn.textContent = 'Ya, Jalankan Sekarang';
                        hint.classList.remove('hidden');
                        return;
                    }
                    sent = true;
                    btn.disabled = true;
                    btn.textContent = 'Memproses pembaruan...';
                    hint.textContent = 'Sedang membuat tabel. Jangan tutup halaman ini.';
                });
            })();
            </script>
        </div>
        @endif
        @if($periode_tabel_ada ?? true)
        <form action="{{ route('admin.periode.store') }}" method="POST" class="p-6 flex flex-col sm:flex-row gap-3 items-end">
            @csrf
            <div class="flex-1 w-full">
                <label for="f-tahun-ajaran" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Tahun Ajaran</label>
                <input id="f-tahun-ajaran" type="text" name="tahun_ajaran" value="{{ old('tahun_ajaran', $periode_aktif?->tahun_ajaran) }}" placeholder="2026/2027" pattern="[0-9]{4}/[0-9]{4}" required class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 text-sm font-semibold">
            </div>
            <div class="flex-1 w-full">
                <label for="f-semester" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Semester</label>
                <select id="f-semester" name="semester" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 text-sm font-semibold">
                    <option value="ganjil" {{ ($periode_aktif?->semester ?? 'ganjil') === 'ganjil' ? 'selected' : '' }}>Ganjil</option>
                    <option value="genap" {{ ($periode_aktif?->semester ?? '') === 'genap' ? 'selected' : '' }}>Genap</option>
                </select>
            </div>
            <button type="submit" class="w-full sm:w-auto px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold rounded-xl">Jadikan Periode Aktif</button>
        </form>
        @if(!empty($daftar_periode) && $daftar_periode->count())
        <div class="px-6 pb-6 text-xs text-slate-500">
            Periode tersimpan: {{ $daftar_periode->map(fn($per) => $per->label() . ($per->is_aktif ? ' (aktif)' : ''))->implode(', ') }}
        </div>
        @endif
        @endif
    </div>

</div>

<script>
(function () {
    // Runtime server (Vercel) tidak punya ekstensi GD, jadi logo tidak
    // bisa dikecilkan di server. Kecilkan di browser sebelum kirim:
    // gambar ulang ke canvas maks 384px sebagai PNG (transparansi tetap),
    // turun bertahap sampai <= 45 KB. Bila gagal, kirim file asli —
    // server menyimpan ke kolom LONGTEXT sehingga tetap berhasil.
    var form = document.getElementById('form-identitas');
    if (!form) return;
    var sudahDikecilkan = false;
    form.addEventListener('submit', function (e) {
        if (sudahDikecilkan) return;
        var input = form.querySelector('input[name="app_logo"]');
        var file = input && input.files && input.files[0];
        if (!file || file.size <= 60 * 1024) return;
        e.preventDefault();
        var kirimAsli = function () { sudahDikecilkan = true; form.submit(); };
        var url = URL.createObjectURL(file);
        var img = new Image();
        img.onload = function () {
            URL.revokeObjectURL(url);
            var ukuran = [384, 320, 256, 192, 160, 128];
            var coba = function (i) {
                if (i >= ukuran.length) { kirimAsli(); return; }
                var maks = ukuran[i];
                var skala = Math.min(1, maks / Math.max(img.naturalWidth, img.naturalHeight));
                var canvas = document.createElement('canvas');
                canvas.width = Math.max(1, Math.round(img.naturalWidth * skala));
                canvas.height = Math.max(1, Math.round(img.naturalHeight * skala));
                var ctx = canvas.getContext('2d');
                if (!ctx) { kirimAsli(); return; }
                ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
                canvas.toBlob(function (blob) {
                    if (!blob) { kirimAsli(); return; }
                    if (blob.size > 45 * 1024 && i < ukuran.length - 1) { coba(i + 1); return; }
                    try {
                        var dt = new DataTransfer();
                        dt.items.add(new File([blob], 'logo-sekolah.png', { type: 'image/png' }));
                        input.files = dt.files;
                    } catch (err) { /* kirim asli bila DataTransfer tidak didukung */ }
                    sudahDikecilkan = true;
                    form.submit();
                }, 'image/png');
            };
            coba(0);
        };
        img.onerror = function () { URL.revokeObjectURL(url); kirimAsli(); };
        img.src = url;
    });
})();
</script>
@endsection
