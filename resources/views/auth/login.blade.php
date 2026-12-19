@extends('layouts.public')
@section('title', 'Login - Spensa Informatika')
@section('content')
<div class="rk-wrap">
 <main class="rk-board" id="rk-board">
  <div class="rk-doodle" aria-hidden="true">&lt;/&gt; &middot; a&sup2;+b&sup2; &middot; 2+2=4</div>
  <div class="rk-top">
   <div class="rk-mascot" id="rk-mascot" aria-hidden="true">
    <svg viewBox="0 0 130 130" role="img" aria-label="Robot Kapur">
     <circle cx="65" cy="14" r="8" fill="#fbbf24"/><rect x="62" y="20" width="6" height="10" fill="#0f766e"/>
     <rect x="24" y="30" width="82" height="68" rx="12" fill="#14532d" stroke="#f59e0b" stroke-width="7"/>
     <text x="36" y="50" fill="#fefce8" font-size="13" font-family="monospace">&lt;/&gt;</text>
     <g class="rk-eye"><circle cx="52" cy="66" r="7" fill="#fff"/><circle cx="52" cy="66" r="3" fill="#14532d"/></g>
     <g class="rk-eye"><circle cx="80" cy="66" r="7" fill="#fff"/><circle cx="80" cy="66" r="3" fill="#14532d"/></g>
     <path class="rk-closed-lid" d="M44 65 Q52 71 60 65" stroke="#fefce8" stroke-width="3.5" fill="none" stroke-linecap="round"/>
     <path class="rk-closed-lid" d="M72 65 Q80 71 88 65" stroke="#fefce8" stroke-width="3.5" fill="none" stroke-linecap="round"/>
     <path id="rk-mouth" d="M54 82 Q66 92 78 82" stroke="#fff" stroke-width="4" fill="none" stroke-linecap="round"/>
     <path d="M26 76 Q8 88 12 104" stroke="#134e4a" stroke-width="11" fill="none" stroke-linecap="round"/>
     <g class="rk-arm-r"><path d="M104 76 Q122 62 120 42" stroke="#134e4a" stroke-width="11" fill="none" stroke-linecap="round"/><circle cx="120" cy="40" r="8" fill="#fbbf24" stroke="#134e4a" stroke-width="3"/></g>
     <rect x="42" y="98" width="10" height="18" rx="5" fill="#134e4a"/><rect x="78" y="98" width="10" height="18" rx="5" fill="#134e4a"/>
     <ellipse cx="45" cy="120" rx="13" ry="6" fill="#14b8a6"/><ellipse cx="85" cy="120" rx="13" ry="6" fill="#14b8a6"/>
    </svg>
   </div>
   <div>
    <h1 class="rk-title">Selamat Datang!</h1>
    <p class="rk-sub">Spensa Informatika<br>Masuk kelas hari ini, yuk.</p>
   </div>
  </div>

  <div class="rk-bubble" id="rk-bubble" aria-live="polite">Halo! Aku Robot Kapur, siap menemanimu.</div>

  <form id="login-form" action="{{ route('login') }}" method="POST">
   @csrf
   @if ($errors->any())
    <div class="rk-error" role="alert">{{ $errors->first() }}</div>
   @endif

   <label class="rk-label" for="username">Username / NISN</label>
   <input class="rk-input" id="username" name="username" type="text" required value="{{ old('username') }}" placeholder="Contoh: NISN kamu" autocomplete="username">

   <label class="rk-label" for="password">Password</label>
   <div class="rk-pw">
    <input class="rk-input" id="password" name="password" type="password" required placeholder="Password Anda" autocomplete="current-password">
    <button type="button" id="rk-toggle-pw" aria-label="Lihat password">Lihat</button>
   </div>

   <button id="login-submit" type="submit" class="rk-submit">
    <span id="login-spinner" class="login-spinner" hidden aria-hidden="true"></span>
    <span id="login-submit-label">Masuk Kelas</span>
   </button>
   <p id="login-status" class="sr-only" role="status" aria-live="polite"></p>

   <div class="rk-back">
    <a href="{{ url('/') }}">&larr; Kembali ke Beranda</a>
   </div>
  </form>
 </main>
</div>
<style>
.rk-wrap{min-height:80vh;display:grid;place-items:center;padding:24px 12px;background:#0f3d24}
.rk-board{width:min(460px,100%);background:#166534;border:12px solid #92400e;border-radius:20px;box-shadow:0 24px 60px rgba(0,0,0,.5);padding:24px 26px 34px;position:relative;overflow:hidden;color:#fefce8;font-family:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif}
.rk-doodle{opacity:.75;font-size:15px;letter-spacing:4px;text-align:right}
.rk-top{display:flex;gap:14px;align-items:center}
.rk-mascot{flex:0 0 118px}.rk-mascot svg{width:118px;height:118px;overflow:visible}
.rk-arm-r{transform-box:fill-box;transform-origin:0% 100%;animation:rk-wave 1.15s ease-in-out infinite alternate}
@keyframes rk-wave{from{transform:rotate(-7deg)}to{transform:rotate(24deg)}}
.rk-eye{transition:transform .28s ease;transform-box:fill-box;transform-origin:center}
.rk-cover .rk-eye{transform:scaleY(.08)}
.rk-closed-lid{opacity:0;transition:opacity .18s ease .1s}
.rk-cover .rk-closed-lid{opacity:1}
.rk-title{margin:0;font-family:"Comic Sans MS","Segoe Print",cursive;font-size:30px;line-height:1.15;color:#fefce8;overflow:hidden;white-space:nowrap;width:0;border-right:3px solid #fefce8;animation:rk-write 2s steps(22) forwards}
@keyframes rk-write{to{width:100%}}
.rk-sub{margin:8px 0 0;opacity:.9;line-height:1.45}
.rk-bubble{background:#fefce8;color:#14532d;border-radius:14px;padding:10px 13px;font-weight:700;margin:16px 0 4px}
.rk-error{background:#fef2f2;color:#b91c1c;border-radius:12px;padding:11px 13px;font-weight:700;margin-top:14px}
.rk-label{display:block;font-weight:700;margin:14px 0 6px;color:#fefce8}
.rk-input{width:100%;min-height:50px;border-radius:13px;padding:12px 14px;font-size:16px;border:2px solid #bbf7d0;background:#fff;color:#111}
.rk-input:focus{outline:3px solid #fde68a;outline-offset:2px}
.rk-pw{position:relative}.rk-pw .rk-input{padding-right:92px}
.rk-pw button{position:absolute;right:8px;top:50%;transform:translateY(-50%);border:0;background:#dcfce7;color:#14532d;border-radius:999px;padding:7px 12px;font-weight:700;cursor:pointer;min-height:36px}
.rk-submit{width:100%;min-height:52px;border:0;border-radius:999px;background:#fef08a;color:#14532d;font-size:17px;font-weight:800;cursor:pointer;margin-top:20px;display:flex;align-items:center;justify-content:center;gap:10px}
.rk-submit:hover{background:#fde047}
.rk-back{margin-top:16px}.rk-back a{color:#fde68a;font-weight:600;display:inline-flex;align-items:center;min-height:44px}
#login-submit:disabled{opacity:.65;cursor:wait;pointer-events:none}
.login-spinner{width:1rem;height:1rem;flex:none;border-radius:9999px;border:2px solid rgba(20,83,45,.3);border-top-color:#14532d;animation:login-spin .7s linear infinite}
@keyframes login-spin{to{transform:rotate(360deg)}}
@media(max-width:430px){.rk-board{padding:20px 18px 34px;border-width:9px}.rk-top{align-items:flex-start}.rk-mascot{flex-basis:92px}.rk-mascot svg{width:92px;height:92px}.rk-title{font-size:25px}}
@media(prefers-reduced-motion:reduce){.rk-board *{animation:none!important;transition:none!important}.rk-title{width:100%}.login-spinner{animation-duration:2s}}
</style>
<script>
(function () {
    var form = document.getElementById('login-form');
    var button = document.getElementById('login-submit');
    var spinner = document.getElementById('login-spinner');
    var label = document.getElementById('login-submit-label');
    var status = document.getElementById('login-status');
    var username = document.getElementById('username');
    var password = document.getElementById('password');
    var toggle = document.getElementById('rk-toggle-pw');
    var mascot = document.getElementById('rk-mascot');
    var bubble = document.getElementById('rk-bubble');
    var mouth = document.getElementById('rk-mouth');
    if (!form || !button) return;

    @if ($errors->any())
    if (mouth) mouth.setAttribute('d', 'M54 88 Q66 78 78 88');
    if (bubble) bubble.textContent = 'Tidak apa-apa, periksa lagi pelan-pelan.';
    @endif

    if (toggle && password) {
        toggle.addEventListener('click', function () {
            var show = password.type === 'password';
            password.type = show ? 'text' : 'password';
            toggle.textContent = show ? 'Sembunyi' : 'Lihat';
            toggle.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Lihat password');
            password.focus();
        });
    }
    if (password && mascot) {
        password.addEventListener('focus', function () {
            mascot.classList.add('rk-cover');
            if (bubble) bubble.textContent = 'Aku tutup mata, kata sandimu rahasia.';
        });
        password.addEventListener('blur', function () {
            mascot.classList.remove('rk-cover');
            if (bubble) bubble.textContent = 'Sudah selesai? Yuk masuk!';
        });
    }
    if (username && mascot) {
        username.addEventListener('input', function () {
            if (username.value.trim().length >= 6) {
                mascot.classList.add('rk-wave');
                if (bubble) bubble.textContent = 'Bagus! Tinggal kata sandinya.';
                setTimeout(function () { mascot.classList.remove('rk-wave'); }, 2100);
            }
        });
    }

    var submitting = false;
    function lock() {
        submitting = true;
        button.disabled = true;
        button.setAttribute('aria-disabled', 'true');
        form.setAttribute('aria-busy', 'true');
        if (spinner) spinner.hidden = false;
        if (label) label.textContent = 'Memproses...';
        if (status) status.textContent = 'Memproses login, mohon tunggu.';
        form.querySelectorAll('input').forEach(function (input) { input.readOnly = true; });
        if (toggle) toggle.disabled = true;
        /* Pengaman: bila server/koneksi menggantung, tombol hidup lagi. */
        setTimeout(function () { if (submitting) unlock(); }, 20000);
    }
    function unlock() {
        submitting = false;
        button.disabled = false;
        button.removeAttribute('aria-disabled');
        form.removeAttribute('aria-busy');
        if (spinner) spinner.hidden = true;
        if (label) label.textContent = 'Masuk Kelas';
        if (status) status.textContent = '';
        form.querySelectorAll('input').forEach(function (input) { input.readOnly = false; });
        if (toggle) toggle.disabled = false;
    }
    form.addEventListener('submit', function (event) {
        if (submitting) { event.preventDefault(); return; }
        if (!form.checkValidity()) return;
        lock();
    });
    form.addEventListener('keydown', function (event) {
        if (submitting && event.key === 'Enter') event.preventDefault();
    });
    window.addEventListener('pageshow', function (event) {
        if (event.persisted) unlock();
    });
})();
</script>
@endsection
