@extends('layouts.app')
@section('title', 'Ganti Kata Sandi')
@section('content')
<div class="max-w-lg mx-auto">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-6 py-5 border-b border-slate-100">
            <h1 class="font-bold text-slate-800 text-lg">Ganti Kata Sandi</h1>
            <p class="text-sm text-slate-500 mt-1">
                @if($wajib ?? false)
                    Password Anda baru direset admin dan hanya berlaku sekali pakai. Buat password baru Anda sendiri untuk melanjutkan.
                @else
                    Buat password baru untuk akun Anda. Perangkat lain yang sedang login akan dikeluarkan.
                @endif
            </p>
        </div>
        @if(session('warning'))
            <div class="mx-6 mt-5 bg-amber-50 border border-amber-200 text-amber-900 text-sm p-3 rounded-xl">{{ session('warning') }}</div>
        @endif
        <form action="{{ route('ganti-password.update') }}" method="POST" class="p-6 space-y-4">
            @csrf
            <div>
                <label for="current_password" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Kata Sandi Saat Ini</label>
                <input id="current_password" type="password" name="current_password" autocomplete="current-password" required
                       class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500">
                @error('current_password')<p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="password" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Kata Sandi Baru (minimal 8 karakter)</label>
                <input id="password" type="password" name="password" autocomplete="new-password" required minlength="8"
                       class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500">
                @error('password')<p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="password_confirmation" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Ulangi Kata Sandi Baru</label>
                <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" required minlength="8"
                       class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500">
            </div>
            <button type="submit" class="w-full min-h-[44px] px-5 py-2.5 bg-[#17663B] hover:bg-[#06472F] text-white text-sm font-bold rounded-xl">Simpan Kata Sandi Baru</button>
        </form>
    </div>
</div>
@endsection
