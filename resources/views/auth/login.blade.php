@extends('layouts.public')
@section('title', 'Login - Sistem Akademik')
@section('content')
<div class="min-h-[80vh] flex items-center justify-center py-8 sm:py-12 px-3 sm:px-6 lg:px-8">
 <div class="max-w-md w-full bg-white p-5 sm:p-10 border border-[#e3ddd0] border-t-4 border-t-[#c07a12]">
 <div>
 <p class="sp-eyebrow">Portal Akademik</p>
 <h2 class="sp-serif mt-2 text-3xl font-bold text-[#10294a]">Masuk sistem</h2>
 <p class="mt-2 text-sm text-[#5d6b7a]">Gunakan username dan password yang diberikan sekolah.</p>
 </div>
 <form class="mt-8 space-y-6" action="{{ route('login') }}" method="POST">
            @csrf
            
            @if ($errors->any())
 <div class="bg-red-50 text-red-500 p-3 rounded-md text-sm">
                    {{ $errors->first() }}
 </div>
            @endif

 <div class="rounded-md shadow-sm -space-y-px">
 <div>
 <label for="username" class="block text-sm font-bold text-[#10294a] mb-1.5">Username / Nomor Induk</label>
 <input id="username" name="username" type="text" required class="block w-full px-3.5 py-3 border border-[#cfc8b8] bg-[#faf8f3] text-[#22303f] rounded-lg text-base sm:text-sm" placeholder="Contoh: 12345" autocomplete="username">
 </div>
 <div>
 <label for="password" class="block text-sm font-bold text-[#10294a] mb-1.5 mt-4">Password</label>
 <input id="password" name="password" type="password" required class="block w-full px-3.5 py-3 border border-[#cfc8b8] bg-[#faf8f3] text-[#22303f] rounded-lg text-base sm:text-sm" placeholder="Password Anda" autocomplete="current-password">
 </div>
 </div>

 <div>
 <button type="submit" class="sp-btn w-full justify-center py-3">
                    Masuk
 </button>
 </div>
            
 <div class="mt-5 pt-4 border-t border-[#e3ddd0]">
 <a href="{{ url('/') }}" class="inline-flex items-center min-h-[44px] text-sm font-medium text-brand hover:text-blue-500">
                    &larr; Kembali ke Beranda
 </a>
 </div>
 </form>
 </div>
</div>
@endsection
