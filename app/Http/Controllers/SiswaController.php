<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use App\Models\User;
use App\Models\Komentar;
use App\Models\Materi;
use App\Models\Tugas;
use Carbon\Carbon;

class SiswaController extends Controller
{
    public function dashboard()
    {
        $siswa = Auth::user()->siswa()->with(['kelas'])->first();
        $periodeAktif = \App\Models\PeriodeAkademik::aktif();
        $periodeAktifId = $periodeAktif?->id;
        $totalAbsen = $hadir = $sakit = $izin = $dispen = $alpha = 0;
        $ujianAktifList = collect();
        $ujianSelesaiPeriode = false;
        $tugasTerbaru = collect();

        if ($siswa) {
            // Kehadiran bulan berjalan saja, ringkas untuk Beranda Hari Ini.
            $agregasiAbsensi = $siswa->absensis()
                ->utamaUntukSiswa()
                ->whereYear('tanggal', now()->year)
                ->whereMonth('tanggal', now()->month)
                ->selectRaw('count(*) as total,
                             sum(case when status = "hadir" then 1 else 0 end) as hadir,
                             sum(case when status = "sakit" then 1 else 0 end) as sakit,
                             sum(case when status = "izin" then 1 else 0 end) as izin,
                             sum(case when status = "dispen" then 1 else 0 end) as dispen,
                             sum(case when status = "alpha" then 1 else 0 end) as alpha')
                ->first();
            $totalAbsen = (int) ($agregasiAbsensi->total ?? 0);
            $hadir = (int) ($agregasiAbsensi->hadir ?? 0);
            $sakit = (int) ($agregasiAbsensi->sakit ?? 0);
            $izin = (int) ($agregasiAbsensi->izin ?? 0);
            $dispen = (int) ($agregasiAbsensi->dispen ?? 0);
            $alpha = (int) ($agregasiAbsensi->alpha ?? 0);

            if ($siswa->kelas_id) {
                $ujianAktifList = \App\Models\Ujian::where('status', 'aktif')
                    ->withCount('soals')
                    ->when($periodeAktifId && \Illuminate\Support\Facades\Schema::hasColumn('ujians', 'periode_id'),
                        fn ($q) => $q->where('periode_id', $periodeAktifId))
                    ->whereHas('kelasList', fn ($q) => $q->where('kelas_id', $siswa->kelas_id))
                    ->whereDoesntHave('hasilUjians', fn ($q) => $q->where('siswa_id', $siswa->id)
                        ->whereIn('status', ['selesai', 'dinilai']))
                    ->latest('tanggal')->get();

                // Misi Ujian hanya centang bila siswa benar-benar sudah
                // menyelesaikan ujian pada periode aktif (bukan karena
                // tidak ada ujian aktif).
                $ujianSelesaiPeriode = \App\Models\HasilUjian::where('siswa_id', $siswa->id)
                    ->whereIn('status', ['selesai', 'dinilai'])
                    ->whereHas('ujian', function ($q) use ($periodeAktifId) {
                        if ($periodeAktifId && \Illuminate\Support\Facades\Schema::hasColumn('ujians', 'periode_id')) {
                            $q->where('periode_id', $periodeAktifId);
                        }
                    })
                    ->exists();

                $tugasTerbaru = Tugas::query()->select(['tugas.id','tugas.guru_id','tugas.periode_id','tugas.judul','tugas.deskripsi','tugas.tipe_target','tugas.kelas_id','tugas.siswa_id','tugas.deadline','tugas.link','tugas.created_at','tugas.updated_at'])->selectRaw('CASE WHEN tugas.file_tugas IS NULL OR tugas.file_tugas = ? THEN 0 ELSE 1 END as ada_file', [''])
                    ->where(function ($q) use ($siswa) {
                        $q->where(function ($qKelas) use ($siswa) {
                            $qKelas->where('tipe_target', 'kelas')
                                ->where(fn ($sub) => $sub
                                    ->whereHas('kelases', fn ($qk) => $qk->where('kelas.id', $siswa->kelas_id))
                                    ->orWhere('kelas_id', $siswa->kelas_id));
                        })->orWhere(function ($qIndividu) use ($siswa) {
                            $qIndividu->where('tipe_target', 'individu')
                                ->where(fn ($sub) => $sub
                                    ->whereHas('siswas', fn ($qs) => $qs->where('siswas.id', $siswa->id))
                                    ->orWhere('siswa_id', $siswa->id));
                        });
                    })
                    ->when($periodeAktifId && \Illuminate\Support\Facades\Schema::hasColumn('tugas', 'periode_id'),
                        fn ($q) => $q->where('tugas.periode_id', $periodeAktifId))
                    ->latest()->take(3)->get();
            }
        }

        $persentaseHadir = $totalAbsen > 0 ? (($hadir + $dispen) / $totalAbsen) * 100 : 0;
        $ujianAktifCount = $ujianAktifList->count();

        return view('siswa.dashboard', compact(
            'siswa', 'periodeAktif', 'ujianAktifList', 'ujianSelesaiPeriode', 'tugasTerbaru',
            'totalAbsen', 'hadir', 'sakit', 'izin', 'dispen', 'alpha',
            'persentaseHadir', 'ujianAktifCount'
        ));
    }

    /**
     * Halaman Tugas Siswa (Per Rombel & Individu)
     */
    public function tugas(Request $request)
    {
        $siswa = Auth::user()->siswa()->with(['kelas'])->first();
        if (!$siswa) {
            return redirect('/login');
        }

        $query = Tugas::with(['guru', 'kelas', 'kelases', 'siswas'])->select(['tugas.id','tugas.guru_id','tugas.periode_id','tugas.judul','tugas.deskripsi','tugas.tipe_target','tugas.kelas_id','tugas.siswa_id','tugas.deadline','tugas.link','tugas.created_at','tugas.updated_at'])->selectRaw('CASE WHEN tugas.file_tugas IS NULL OR tugas.file_tugas = ? THEN 0 ELSE 1 END as ada_file', [''])
            ->where(function($q) use ($siswa) {
                $q->where(function($qKelas) use ($siswa) {
                    $qKelas->where('tipe_target', 'kelas')
                           ->where(function($sub) use ($siswa) {
                               $sub->whereHas('kelases', function($qk) use ($siswa) {
                                   $qk->where('kelas.id', $siswa->kelas_id);
                               })->orWhere('kelas_id', $siswa->kelas_id);
                           });
                })->orWhere(function($qIndividu) use ($siswa) {
                    $qIndividu->where('tipe_target', 'individu')
                              ->where(function($sub2) use ($siswa) {
                                  $sub2->whereHas('siswas', function($qs) use ($siswa) {
                                      $qs->where('siswas.id', $siswa->id);
                                  })->orWhere('siswa_id', $siswa->id);
                              });
                });
            });

        if ($request->filled('search')) {
            $search = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], (string) $request->search);
            $query->where(function($q) use ($search) {
                $q->where('judul', 'like', "%{$search}%")
                  ->orWhere('deskripsi', 'like', "%{$search}%");
            });
        }

        // Hanya tugas periode aktif (kolom periode_id ditambah migrasi
        // 2026_12_17_250000; sebelum migrasi jalan, tampilkan seperti lama).
        $periodeAktifId = \App\Models\PeriodeAkademik::aktifId();
        $query->when($periodeAktifId && \Illuminate\Support\Facades\Schema::hasColumn('tugas', 'periode_id'),
            fn ($q) => $q->where('tugas.periode_id', $periodeAktifId));

        $tugasList = $query->latest()->paginate(12)->withQueryString();

        return view('siswa.tugas', compact('siswa', 'tugasList'));
    }

    public function materi(Request $request)
    {
        return redirect()->route('siswa.tugas');
    }

    /**
     * Halaman Pengaturan Akun & Profil Siswa
     */
    public function profilSaya()
    {
        $siswa = Auth::user()->siswa()->with(['kelas'])->first();
        $user = Auth::user();
        return view('siswa.profil', compact('siswa', 'user'));
    }

    /**
     * Halaman Khusus Kesan & Masukan Pembelajaran Siswa
     */
    public function kesanMasukan()
    {
        $siswa = Auth::user()->siswa()->with(['kelas'])->first();
        
        $komentars = collect([]);
        $canComment = true;
        $daysRemaining = 0;

        if ($siswa) {
            $komentars = Komentar::where('siswa_id', $siswa->id)
                ->orderBy('created_at', 'desc')
                ->paginate(20)->withQueryString();

            $lastKomentar = $komentars->first();
            if ($lastKomentar) {
                $daysDiff = Carbon::parse($lastKomentar->created_at)->diffInDays(Carbon::now());
                if ($daysDiff < 7) {
                    $canComment = false;
                    $daysRemaining = 7 - $daysDiff;
                }
            }
        }

        return view('siswa.kesan-masukan', compact('siswa', 'komentars', 'canComment', 'daysRemaining'));
    }

    public function updateProfil(Request $request)
    {
        $user = Auth::user();

        // Ganti username wajib verifikasi password saat ini (butir 38),
        // sama seperti ganti password; ganti foto saja tidak wajib.
        $gantiUsername = $request->input('username') !== $user->username;
        $request->validate([
            'username' => 'required|string|max:50|unique:users,username,' . $user->id,
            'current_password' => [($gantiUsername || $request->filled('password')) ? 'required' : 'nullable',
                'string', 'current_password'],
            'password' => 'nullable|string|min:8|confirmed',
            'password_confirmation' => 'required_with:password|nullable|string',
            'avatar'   => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ], [
            'current_password.required' => 'Kata sandi saat ini wajib diisi untuk mengganti username atau kata sandi.',
            'current_password.current_password' => 'Kata sandi lama yang Anda masukkan salah.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak sama.',
            'password_confirmation.required_with' => 'Konfirmasi kata sandi baru wajib diisi.',
        ]);

        // Tidak ada yang diubah: username sama, kata sandi kosong, tanpa foto baru.
        if ($request->username === $user->username
            && !$request->filled('password')
            && !$request->hasFile('avatar')) {
            return back()->with('info', 'Tidak ada perubahan data. Isi atau ubah data terlebih dahulu bila ingin menyimpan.');
        }

        $dataToUpdate = [
            'username' => $request->username,
        ];

        if ($request->filled('password')) {
            $dataToUpdate['password'] = Hash::make($request->password);
            // Password pilihan siswa sendiri: proses bertahap password=NISN
            // tidak boleh menimpanya lagi.
            \App\Services\NisnService::tandaiPasswordSelesai($user->id);
        }

        $oldAvatar = null;
        if ($request->hasFile('avatar')) {
            try {
                // Upload baru DULU sebelum menghapus yang lama
                $dataToUpdate['avatar'] = \App\Services\FileStorageService::upload($request->file('avatar'), 'avatars');
                $oldAvatar = $user->avatar;
            } catch (\Exception $e) {
                return back()->with('error', 'Gagal mengunggah foto profil. Silakan coba lagi.');
            }
        }

        try {
            $user->update($dataToUpdate);
        } catch (\Exception $e) {
            return back()->with('error', 'Data gagal tersimpan. Silakan coba lagi.');
        }

        if ($request->filled('password')) {
            \App\Support\SesiPengguna::tendangSemua($user, $request->session()->getId());
            $request->session()->regenerate();
        }

        // Hapus avatar lama SETELAH data baru berhasil tersimpan
        if ($oldAvatar && !str_starts_with($oldAvatar, 'data:image')) {
            \App\Services\FileStorageService::delete($oldAvatar, 'avatars');
        }

        return back()->with('success', 'Data berhasil tersimpan.');
    }

    public function storeKomentar(Request $request)
    {
        $request->validate([
            'isi_komentar' => 'required|string|max:300',
        ]);

        $siswa = Auth::user()->siswa;
        if (!$siswa) {
            return back()->withErrors(['Akses ditolak.']);
        }

        $lastKomentar = Komentar::where('siswa_id', $siswa->id)
            ->latest('created_at')
            ->first();

        if ($lastKomentar) {
            $daysDiff = Carbon::parse($lastKomentar->created_at)->diffInDays(Carbon::now());
            if ($daysDiff < 7) {
                return back()->withErrors(['Anda hanya dapat mengirim komentar 1 kali dalam 7 hari.']);
            }
        }

        $data = [
            'siswa_id' => $siswa->id,
            'isi_komentar' => $request->isi_komentar,
            'is_anonim' => $request->has('is_anonim') ? true : false,
        ];
        if (\Illuminate\Support\Facades\Schema::hasColumn('komentars', 'status')) {
            $data['status'] = 'menunggu';
        }
        Komentar::create($data);
        \Illuminate\Support\Facades\Cache::forget(\App\Http\Controllers\PublicController::KUNCI_CACHE_BERANDA);

        return back()->with('success', 'Komentar berhasil dikirim dan menunggu persetujuan admin sebelum tampil di halaman utama.');
    }

    /**
     * Halaman Kehadiran Saya untuk Siswa (Read-Only)
     */
    public function kehadiranSaya(Request $request)
    {
        $siswa = Auth::user()->siswa()->with(['kelas'])->first();

        if (!$siswa) {
            return redirect('/app/dashboard-siswa')->withErrors(['Data siswa tidak ditemukan.']);
        }

        // Hanya data kehadiran periode aktif yang ditampilkan.
        $periodeAktif = \App\Models\PeriodeAkademik::aktif();
        $periodeAktifId = $periodeAktif?->id;
        $filterPeriode = $periodeAktifId && \Illuminate\Support\Facades\Schema::hasColumn('absensis', 'periode_id');

        // Single optimized aggregation query to get rekap counts
        $rekapQuery = DB::table('absensis')
            ->where('siswa_id', $siswa->id)
            ->when(\App\Models\Absensi::kolomSumberAda(), function ($q) {
                $q->where(function ($w) {
                    $w->where('absensis.sumber', 'wali')
                        ->orWhereNotExists(function ($sub) {
                            $sub->selectRaw('1')->from('absensis as w')
                                ->whereColumn('w.siswa_id', 'absensis.siswa_id')
                                ->whereColumn('w.tanggal', 'absensis.tanggal')
                                ->where('w.sumber', 'wali');
                        });
                });
            })
            ->when($filterPeriode, fn ($q) => $q->where('periode_id', $periodeAktifId))
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status')
            ->toArray();

        // Standardize status counts (lowercase keys)
        $rekapLower = [];
        foreach ($rekapQuery as $stKey => $cnt) {
            $rekapLower[strtolower(trim($stKey))] = (int)$cnt;
        }

        $rekap = [
            'hadir'  => $rekapLower['hadir'] ?? 0,
            'sakit'  => $rekapLower['sakit'] ?? 0,
            'izin'   => $rekapLower['izin'] ?? 0,
            'alpa'   => $rekapLower['alpha'] ?? ($rekapLower['alpa'] ?? 0),
            'dispen' => $rekapLower['dispen'] ?? 0,
            'total'  => array_sum($rekapLower),
        ];

        // Paginated attendance list sorted by date descending (latest first)
        $absensis = $siswa->absensis()
            ->utamaUntukSiswa()
            ->when($filterPeriode, fn ($q) => $q->where('periode_id', $periodeAktifId))
            ->orderBy('tanggal', 'desc')
            ->paginate(15);

        return view('siswa.kehadiran', compact('siswa', 'rekap', 'absensis', 'periodeAktif'));
    }
}
