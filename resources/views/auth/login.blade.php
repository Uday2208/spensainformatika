@extends('layouts.public')
@section('title', 'Login - Sistem Akademik')
@section('content')
<div class="min-h-[80vh] flex items-center justify-center py-8 sm:py-12 px-3 sm:px-6 lg:px-8">
 <div class="max-w-md w-full bg-white p-5 sm:p-10 border border-[#e3ddd0] border-t-4 border-t-[#c07a12]">
 <div>
 <p class="sp-section-label">Portal Akademik</p>
 <h2 class="sp-serif mt-2 text-3xl font-bold text-[#10294a]">Masuk sistem</h2>
 <p class="mt-2 text-sm text-[#5d6b7a]">Gunakan username dan password yang diberikan sekolah.</p>
 </div>
 <form id="login-form" class="mt-8 space-y-6" action="{{ route('login') }}" method="POST">
            @csrf
            
            @if ($errors->any())
 <div class="bg-red-50 text-red-500 p-3 rounded-md text-sm">
                    {{ $errors->first() }}
 </div>
            @endif

 <div class="rounded-md shadow-sm -space-y-px">
 <div>
 <label for="username" class="block text-sm font-bold text-[#10294a] mb-1.5">Username / Nomor Induk</label>
 <input id="username" name="username" type="text" required value="{{ old('username') }}" class="block w-full px-3.5 py-3 border border-[#cfc8b8] bg-[#faf8f3] text-[#22303f] rounded-lg text-base sm:text-sm" placeholder="Contoh: 12345" autocomplete="username">
 </div>
 <div>
 <label for="password" class="block text-sm font-bold text-[#10294a] mb-1.5 mt-4">Password</label>
 <input id="password" name="password" type="password" required class="block w-full px-3.5 py-3 border border-[#cfc8b8] bg-[#faf8f3] text-[#22303f] rounded-lg text-base sm:text-sm" placeholder="Password Anda" autocomplete="current-password">
 </div>
 </div>

 <div>
 <button id="login-submit" type="submit" class="sp-btn w-full justify-center py-3">
 <span id="login-spinner" class="login-spinner" hidden aria-hidden="true"></span>
 <span id="login-submit-label">Masuk</span>
 </button>
 <p id="login-status" class="sr-only" role="status" aria-live="polite"></p>
 </div>
            
 <div class="mt-5 pt-4 border-t border-[#e3ddd0]">
 <a href="{{ url('/') }}" class="inline-flex items-center min-h-[44px] text-sm font-medium text-brand hover:text-blue-500">
                    &larr; Kembali ke Beranda
 </a>
 </div>
 </form>
 </div>
</div>
<style>
    #login-submit:disabled { opacity: .65; cursor: wait; pointer-events: none; }
    .login-spinner {
        width: 1rem; height: 1rem; flex: none; border-radius: 9999px;
        border: 2px solid rgba(255,255,255,.35); border-top-color: #fff;
        animation: login-spin .7s linear infinite;
    }
    @keyframes login-spin { to { transform: rotate(360deg); } }
    @media (prefers-reduced-motion: reduce) {
        .login-spinner { animation-duration: 2s; }
    }
</style>
<script>
(function () {
    var form = document.getElementById('login-form');
    var button = document.getElementById('login-submit');
    var spinner = document.getElementById('login-spinner');
    var label = document.getElementById('login-submit-label');
    var status = document.getElementById('login-status');
    if (!form || !button) return;

    var submitting = false;

    function lock() {
        submitting = true;
        button.disabled = true;
        button.setAttribute('aria-disabled', 'true');
        form.setAttribute('aria-busy', 'true');
        if (spinner) spinner.hidden = false;
        if (label) label.textContent = 'Memproses...';
        if (status) status.textContent = 'Memproses login, mohon tunggu.';
        // readonly, bukan disabled: nilai tetap terkirim ke server.
        form.querySelectorAll('input').forEach(function (input) { input.readOnly = true; });
    }

    function unlock() {
        submitting = false;
        button.disabled = false;
        button.removeAttribute('aria-disabled');
        form.removeAttribute('aria-busy');
        if (spinner) spinner.hidden = true;
        if (label) label.textContent = 'Masuk';
        if (status) status.textContent = '';
        form.querySelectorAll('input').forEach(function (input) { input.readOnly = false; });
    }

    form.addEventListener('submit', function (event) {
        // Klik/Enter berikutnya selama proses: abaikan, jangan kirim ulang.
        if (submitting) {
            event.preventDefault();
            return;
        }
        // Validasi bawaan browser gagal: tombol tetap hidup, tidak dikunci.
        if (!form.checkValidity()) return;
        lock();
    });

    // Enter berulang saat proses berjalan tidak boleh memicu apa pun.
    form.addEventListener('keydown', function (event) {
        if (submitting && event.key === 'Enter') event.preventDefault();
    });

    // Kembali lewat tombol Back (bfcache) setelah gagal/batal: tombol hidup lagi.
    window.addEventListener('pageshow', function (event) {
        if (event.persisted) unlock();
    });
})();
</script>
@endsection
