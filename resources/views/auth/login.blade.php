@extends('layouts.public')
@section('title', 'Login - Spensa Informatika')
@section('content')
<div class="rk-wrap">
 <main class="rk-board" id="rk-board" data-ada-error="{{ $errors->any() ? 1 : 0 }}">
  <div class="rk-doodle" aria-hidden="true">&lt;/&gt; &middot; a&sup2;+b&sup2; &middot; 2+2=4</div>
  <div class="rk-top">
   <div class="rk-mascot" id="rk-mascot" aria-hidden="true">
    <svg viewBox="0 0 130 130" role="img" aria-label="Robot Kapur">
     <g class="rk-head">
     <circle cx="65" cy="14" r="8" fill="#fbbf24"/><rect x="62" y="20" width="6" height="10" fill="#0f766e"/>
     <rect x="24" y="30" width="82" height="68" rx="12" fill="#14532d" stroke="#f59e0b" stroke-width="7"/>
     <text x="36" y="50" fill="#fefce8" font-size="13" font-family="monospace">&lt;/&gt;</text>
     <g class="rk-eye"><circle cx="52" cy="66" r="7" fill="#fff"/><circle class="rk-pupil" cx="52" cy="66" r="3" fill="#14532d"/></g>
     <g class="rk-eye"><circle cx="80" cy="66" r="7" fill="#fff"/><circle class="rk-pupil" cx="80" cy="66" r="3" fill="#14532d"/></g>
     <path class="rk-closed-lid" d="M44 65 Q52 71 60 65" stroke="#fefce8" stroke-width="3.5" fill="none" stroke-linecap="round"/>
     <path class="rk-closed-lid" d="M72 65 Q80 71 88 65" stroke="#fefce8" stroke-width="3.5" fill="none" stroke-linecap="round"/>
     <path id="rk-mouth" d="M54 82 Q66 92 78 82" stroke="#fff" stroke-width="4" fill="none" stroke-linecap="round"/>
     </g>
     <path d="M26 76 Q8 88 12 104" stroke="#134e4a" stroke-width="11" fill="none" stroke-linecap="round"/>
     <g class="rk-arm-r"><path d="M104 76 Q122 62 120 42" stroke="#134e4a" stroke-width="11" fill="none" stroke-linecap="round"/><circle class="rk-wave-hand" cx="120" cy="40" r="8" fill="#fbbf24" stroke="#134e4a" stroke-width="3"/><path class="rk-thumb-hand" d="M114 46 v-14 a6 6 0 0 1 12 0 v6 h7 a5 5 0 0 1 5 6 l-2 10 a6 6 0 0 1-6 5 h-16 z" fill="#fbbf24" stroke="#134e4a" stroke-width="3" stroke-linejoin="round"/></g>
     <g class="rk-leg-l"><rect x="42" y="98" width="10" height="18" rx="5" fill="#134e4a"/><ellipse cx="45" cy="120" rx="13" ry="6" fill="#14b8a6"/></g>
     <g class="rk-leg-r"><rect x="78" y="98" width="10" height="18" rx="5" fill="#134e4a"/><ellipse cx="85" cy="120" rx="13" ry="6" fill="#14b8a6"/></g>
    </svg>
   </div>
   <div class="rk-reveal rk-d1">
    <h1 class="rk-title">Selamat Datang!</h1>
    <p class="rk-sub">Spensa Informatika<br>Masuk kelas hari ini, yuk.</p>
   </div>
  </div>

  <div class="rk-bubble rk-reveal rk-d2" id="rk-bubble" aria-live="polite">Halo! Aku Robot Kapur, siap menemanimu.</div>

  <form id="login-form" action="{{ route('login') }}" method="POST" data-ada-error="{{ $errors->any() ? 1 : 0 }}">
   @csrf
   <div class="rk-error" id="rk-error" role="alert" @unless($errors->any()) hidden @endunless>{{ $errors->first() }}</div>

   <div class="rk-field rk-reveal rk-d3" id="rk-field-username">
    <label class="rk-label" for="username">Nama Pengguna / NISN</label>
    <input class="rk-input" id="username" name="username" type="text" required value="{{ old('username') }}" placeholder="Contoh: NISN kamu" autocomplete="username" autocapitalize="none" autocorrect="off" spellcheck="false">
    <span class="rk-line" aria-hidden="true"></span>
   </div>

   <div class="rk-field rk-reveal rk-d4" id="rk-field-password">
    <label class="rk-label" for="password">Kata Sandi</label>
    <div class="rk-pw">
     <input class="rk-input" id="password" name="password" type="password" required placeholder="Kata sandi Anda" autocomplete="current-password">
     <button type="button" id="rk-toggle-pw" aria-label="Lihat kata sandi" aria-pressed="false">Lihat</button>
    </div>
    <span class="rk-line" aria-hidden="true"></span>
   </div>

   <button id="login-submit" type="submit" class="rk-submit rk-reveal rk-d5">
    <span id="login-robot" class="rk-btn-robot" aria-hidden="true">
     <svg viewBox="0 0 48 48" focusable="false">
      <g class="rk-btn-body">
       <circle cx="24" cy="4" r="3" fill="#f59e0b"/><rect x="23" y="6" width="2.4" height="4" fill="#0f766e"/>
       <rect x="12" y="10" width="24" height="19" rx="6" fill="#14532d" stroke="#f59e0b" stroke-width="2.6"/>
       <circle cx="19.5" cy="19" r="2.6" fill="#fff"/><circle cx="28.5" cy="19" r="2.6" fill="#fff"/>
       <path d="M19 25 Q24 28.5 29 25" stroke="#fff" stroke-width="2" fill="none" stroke-linecap="round"/>
       <rect x="17" y="30" width="14" height="8" rx="3" fill="#0f766e"/>
       <g class="rk-btn-arm rk-btn-arm-l"><path d="M17 32 L11 37" stroke="#134e4a" stroke-width="3.4" stroke-linecap="round"/></g>
       <g class="rk-btn-arm rk-btn-arm-r"><path d="M31 32 L37 37" stroke="#134e4a" stroke-width="3.4" stroke-linecap="round"/></g>
      </g>
      <g class="rk-btn-leg rk-btn-leg-l"><path d="M20 38 L18.5 44" stroke="#134e4a" stroke-width="3.6" stroke-linecap="round"/><ellipse cx="17.5" cy="45" rx="4" ry="2" fill="#14b8a6"/></g>
      <g class="rk-btn-leg rk-btn-leg-r"><path d="M28 38 L29.5 44" stroke="#134e4a" stroke-width="3.6" stroke-linecap="round"/><ellipse cx="30.5" cy="45" rx="4" ry="2" fill="#14b8a6"/></g>
     </svg>
    </span>
    <span id="login-submit-label">Masuk Kelas</span>
   </button>
   <p id="login-status" class="sr-only" role="status" aria-live="polite"></p>

   <div class="rk-back rk-reveal rk-d5">
    <a href="{{ url('/') }}">&larr; Kembali ke Beranda</a>
   </div>
  </form>
 </main>
</div>

@endsection
