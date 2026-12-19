@extends('layouts.app')
@section('title', 'Akun & Profil Saya')
@section('page_title', 'Pengaturan Akun')
@section('content')

@if(session('success'))
<div data-sp-sukses class="mb-4 flex items-center gap-3 bg-emerald-50 border border-emerald-200 text-emerald-800 p-4 rounded-2xl shadow-xs">
    <p class="font-semibold text-sm">{{ session('success') }}</p>
</div>
@endif

@if(session('info'))
<div class="mb-4 flex items-center gap-3 bg-amber-50 border border-amber-200 text-amber-800 p-4 rounded-2xl shadow-xs">
    <p class="font-semibold text-sm">{{ session('info') }}</p>
</div>
@endif

@if(session('error'))
<div class="mb-4 flex items-center gap-3 bg-red-50 border border-red-200 text-red-800 p-4 rounded-2xl shadow-xs">
    <p class="font-semibold text-sm">{{ session('error') }}</p>
</div>
@endif

@if($errors->any())
<div class="mb-4 flex items-start gap-3 bg-red-50 border border-red-200 text-red-800 p-4 rounded-2xl shadow-xs">
    <div class="flex-1">
        <strong class="block text-sm font-bold">Gagal Menyimpan:</strong>
        <ul class="list-disc ml-5 text-xs text-red-700 mt-1">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
</div>
@endif

<div class="max-w-2xl bg-white sp-radius-lg border border-slate-200 shadow-sm p-6 sm:p-8">
    <div class="flex items-center gap-3 pb-4 mb-6 border-b border-slate-100">
        <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center flex-shrink-0" aria-hidden="true"><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg></div>
        <div>
            <h2 class="text-base sm:text-lg font-black text-slate-800">Pengaturan Akun & Profil</h2>
            <p class="text-xs text-slate-500">Perbarui foto profil, username login, atau ubah kata sandi akun Anda.</p>
        </div>
    </div>

    <form action="{{ url('/app/profil') }}" method="POST" enctype="multipart/form-data" class="space-y-5" data-sp-tanpa-animasi-kirim>
        @csrf
        @method('PUT')

        <!-- Identitas Sekolah (Read-Only) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 bg-slate-50/80 p-4 rounded-2xl border border-slate-200/80">
            <div>
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Nama Lengkap</span>
                <span class="text-sm font-black text-slate-800 block mt-0.5">{{ $user->name }}</span>
            </div>
            <div>
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Kelas & NISN</span>
                <span class="text-sm font-bold text-slate-700 block mt-0.5">
                    Kelas {{ $siswa->kelas->nama_kelas ?? '-' }} | NISN: {{ $siswa->nisn ?? '-' }}
                </span>
            </div>
        </div>

        <!-- Upload Foto Profil -->
        <div>
            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Foto Profil Siswa</label>
            <div class="flex flex-wrap items-center gap-4">
                @php $inisialProfil = collect(explode(' ', trim($user->name)))->filter()->take(2)->map(fn($k) => mb_strtoupper(mb_substr($k,0,1)))->implode(''); @endphp
                <div class="relative w-20 h-20 rounded-2xl border-2 border-blue-500 overflow-hidden bg-[#17663B] text-white text-2xl font-extrabold flex items-center justify-center flex-shrink-0 shadow-xs" aria-hidden="true">
                    {{ $inisialProfil }}
                    @if(!empty($user->avatar))<img src="{{ $user->avatar_url }}" class="absolute inset-0 w-full h-full object-cover" alt="" onerror="this.remove()">@endif
                </div>
                <div class="flex-1">
                    <input type="file" id="siswaAvatarInput" name="avatar" accept=".jpg,.jpeg,.png,.webp" onchange="compressSiswaAvatar(this)" class="w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 border border-slate-200 rounded-2xl p-1 bg-slate-50 cursor-pointer">
                    <p class="text-[11px] text-slate-400 mt-1.5">Format: JPG, PNG, WEBP (Foto otomatis dioptimasi agar hemat kuota).</p>
                </div>
            </div>
        </div>
        
        <!-- Username Login -->
        <div>
            <label for="siswaUsernameInput" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Username Login</label>
            <input type="text" id="siswaUsernameInput" name="username" value="{{ old('username', $user->username) }}" data-username-awal="{{ $user->username }}" required placeholder="buat username tanpa spasi" autocomplete="username" class="input-compact w-full bg-slate-50 rounded-2xl px-4 py-3 min-h-[44px] font-bold text-slate-800 text-sm border-slate-200 focus:bg-white">
            <p class="text-[11px] text-amber-700 bg-amber-50 border border-amber-200 rounded-xl px-3 py-2 mt-1.5">
                <strong>Peringatan:</strong> bila username diganti, login berikutnya wajib memakai username baru. Catat username baru agar tidak terkunci dari akun dan ujian. Username standar adalah NISN dan dibuat tanpa spasi.
            </p>
        </div>
        
        <!-- Ganti Kata Sandi -->
        <div class="space-y-4 border border-slate-200 rounded-2xl p-4">
            <div>
                <label for="current_password" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Kata Sandi Lama</label>
                <input type="password" id="current_password" name="current_password" placeholder="Kata sandi lama" autocomplete="current-password" class="input-compact w-full bg-slate-50 rounded-2xl px-4 py-3 min-h-[44px] text-sm border-slate-200 focus:bg-white">
            </div>
            <div>
                <label for="password" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Kata Sandi Baru (Opsional)</label>
                <input type="password" id="password" name="password" minlength="8" placeholder="Kosongkan bila tetap" autocomplete="new-password" class="input-compact w-full bg-slate-50 rounded-2xl px-4 py-3 min-h-[44px] text-sm border-slate-200 focus:bg-white">
                <p class="text-[11px] text-slate-400 mt-1">Minimal 8 karakter.</p>
            </div>
            <div>
                <label for="password_confirmation" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Konfirmasi Kata Sandi Baru</label>
                <input type="password" id="password_confirmation" name="password_confirmation" minlength="8" placeholder="Ketik ulang kata sandi baru" autocomplete="new-password" class="input-compact w-full bg-slate-50 rounded-2xl px-4 py-3 min-h-[44px] text-sm border-slate-200 focus:bg-white">
            </div>
        </div>
        
        <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-3">
            <a href="{{ route('siswa.dashboard') }}" class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs rounded-xl transition-all">
                Kembali ke Dashboard
            </a>
            <button type="submit" id="siswaSimpanBtn" class="px-6 py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-extrabold text-xs rounded-xl shadow-md active:scale-95 transition-all disabled:opacity-60 disabled:cursor-wait">
                Simpan Perubahan
            </button>
        </div>
        <p id="siswaProfilKeterangan" class="hidden text-xs font-semibold rounded-xl px-3 py-2 mt-3" role="status" aria-live="polite"></p>
    </form>
</div>

<div class="max-w-2xl mt-4 bg-white sp-radius-lg border border-slate-200 shadow-sm p-6 sm:p-8">
    <h2 class="text-base sm:text-lg font-black text-slate-800">Animasi</h2>
    <label for="sp-saklar-animasi" class="mt-3 flex min-h-[44px] cursor-pointer items-center justify-between gap-4">
        <span class="text-sm font-semibold text-slate-700">Kurangi animasi<span class="block text-xs font-medium text-slate-500">Robot Kapur dan gerakan lain berhenti bergerak.</span></span>
        <input type="checkbox" id="sp-saklar-animasi" class="h-6 w-6 shrink-0 accent-[#17663B]">
    </label>
</div>

<div class="max-w-2xl mt-4 bg-white sp-radius-lg border border-slate-200 shadow-sm p-6 sm:p-8">
    <h2 class="text-base sm:text-lg font-black text-slate-800">Kesan &amp; Masukan</h2>
    <p class="text-xs text-slate-500 mt-1">Sampaikan kesan dan masukan pembelajaran Informatika kepada guru.</p>
    <a href="{{ url('/app/kesan-masukan') }}" class="mt-4 inline-flex min-h-[44px] items-center rounded-xl bg-[#17663B] px-5 py-2.5 text-xs font-extrabold text-white transition-all hover:opacity-90">Buka Kesan &amp; Masukan</a>
</div>

<script>
let compressedSiswaAvatarBlob = null;

function compressSiswaAvatar(input) {
    if (!input.files || !input.files[0]) return;
    const file = input.files[0];
    compressedSiswaAvatarBlob = null;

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

                let srcX = 0, srcY = 0, srcSize = Math.min(img.width, img.height);
                if (img.width > img.height) {
                    srcX = (img.width - img.height) / 2;
                } else {
                    srcY = (img.height - img.width) / 2;
                }

                ctx.drawImage(img, srcX, srcY, srcSize, srcSize, 0, 0, targetSize, targetSize);

                canvas.toBlob(function(blob) {
                    if (blob && blob.size > 0) {
                        compressedSiswaAvatarBlob = blob;
                    }
                }, 'image/jpeg', 0.85);
            } catch (err) {
                compressedSiswaAvatarBlob = null;
            }
        };
        img.src = e.target.result;
    };
    reader.readAsDataURL(file);
}

document.addEventListener('DOMContentLoaded', function() {
    const profileForm = document.querySelector('form[action="{{ url('/app/profil') }}"]');
    if (profileForm) {
        profileForm.addEventListener('submit', function(e) {
            const usernameInput = document.getElementById('siswaUsernameInput');
            const keterangan = document.getElementById('siswaProfilKeterangan');
            const adaPerubahan =
                (usernameInput && usernameInput.value.trim() !== usernameInput.dataset.usernameAwal) ||
                document.getElementById('password').value !== '' ||
                document.getElementById('siswaAvatarInput').files.length > 0;
            if (!adaPerubahan) {
                e.preventDefault();
                keterangan.textContent = 'Tidak ada perubahan data. Isi atau ubah data terlebih dahulu bila ingin menyimpan.';
                keterangan.className = 'text-xs font-semibold rounded-xl px-3 py-2 mt-3 bg-amber-50 border border-amber-200 text-amber-800';
                return;
            }
            if (usernameInput && usernameInput.value.trim() !== usernameInput.dataset.usernameAwal) {
                const yakin = confirm('Username akan diganti menjadi "' + usernameInput.value.trim() + '". Login berikutnya wajib memakai username baru ini. Catat username baru agar tidak terkunci dari akun dan ujian. Lanjutkan?');
                if (!yakin) {
                    e.preventDefault();
                    return;
                }
            }
            const simpanBtn = document.getElementById('siswaSimpanBtn');
            if (simpanBtn) {
                simpanBtn.disabled = true;
                simpanBtn.innerText = 'Memproses...';
            }
            if (keterangan) {
                keterangan.textContent = 'Menyimpan data...';
                keterangan.className = 'text-xs font-semibold rounded-xl px-3 py-2 mt-3 bg-blue-50 border border-blue-200 text-blue-800';
            }
            if (compressedSiswaAvatarBlob) {
                e.preventDefault();
                const formData = new FormData(profileForm);
                formData.set('avatar', compressedSiswaAvatarBlob, 'avatar.jpg');

                const submitBtn = profileForm.querySelector('button[type="submit"]');
                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.innerText = 'Menyimpan...';
                }

                fetch('{{ url("/app/profil") }}', {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    body: formData,
                    redirect: 'manual'
                })
                .then(response => {
                    if (response.status === 200 || response.type === 'opaqueredirect' || response.status === 0) {
                        window.location.reload();
                    } else {
                        alert('Gagal menyimpan profil. Silakan coba lagi.');
                        if (submitBtn) { submitBtn.disabled = false; submitBtn.innerText = 'Simpan Perubahan'; }
                    }
                })
                .catch(() => {
                    alert('Koneksi terputus. Silakan coba lagi.');
                    if (submitBtn) { submitBtn.disabled = false; submitBtn.innerText = 'Simpan Perubahan'; }
                });
            }
        });
    }
});
</script>

@endsection
