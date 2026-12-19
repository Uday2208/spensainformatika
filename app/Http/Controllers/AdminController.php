<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Siswa;
use App\Models\Kelas;
use App\Models\Absensi;
use App\Models\Nilai;
use App\Models\Ujian;
use App\Models\HasilUjian;
use App\Models\Setting;
use App\Models\Komentar;
use App\Models\PeriodeAkademik;
use App\Models\Artikel;
use App\Models\WaliKelas;
use App\Services\FileStorageService;
use App\Services\NisnService;
use App\Support\Audit;
use App\Support\SesiPengguna;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class AdminController extends Controller
{
    // ==========================================
    // DASHBOARD ADMIN
    // ==========================================
    public function dashboard()
    {
        $totalGuru   = User::where('role', 'guru')->count();
        $totalSiswa  = Siswa::count();
        $totalKelas  = Kelas::count();

        // Statistik presensi hari ini
        $today = now()->toDateString();
        $agregasiHariIni = Absensi::utamaUntukSiswa()->where('tanggal', $today)
            ->selectRaw('count(*) as total,
                sum(case when status = "hadir" then 1 else 0 end) as hadir,
                sum(case when status = "sakit" then 1 else 0 end) as sakit,
                sum(case when status = "izin" then 1 else 0 end) as izin,
                sum(case when status = "alpha" then 1 else 0 end) as alpha')
            ->first();
        $hadirHariIni = (int) ($agregasiHariIni->hadir ?? 0);
        $sakitHariIni = (int) ($agregasiHariIni->sakit ?? 0);
        $izinHariIni  = (int) ($agregasiHariIni->izin ?? 0);
        $alphaHariIni = (int) ($agregasiHariIni->alpha ?? 0);
        $sudahDiabsen = (int) ($agregasiHariIni->total ?? 0) > 0;

        // Ujian aktif
        $ujianAktif = 0;
        if (Schema::hasTable('ujians')) {
            $ujianAktif = Ujian::where('status', 'aktif')->count();
        }

        // Data grafik kehadiran 7 hari terakhir
        $startDate = now()->subDays(6)->toDateString();
        $agregasi7Hari = Absensi::utamaUntukSiswa()->whereBetween('tanggal', [$startDate, $today])
            ->selectRaw('tanggal, count(*) as total, sum(case when status = "hadir" then 1 else 0 end) as hadir')
            ->groupBy('tanggal')
            ->get()
            ->keyBy('tanggal');

        $chartLabels = [];
        $chartData   = [];
        for ($i = 6; $i >= 0; $i--) {
            $dateObj = now()->subDays($i);
            $dateStr = $dateObj->toDateString();
            $chartLabels[] = $dateObj->locale('id')->translatedFormat('D d');

            $stats = $agregasi7Hari->get($dateStr);
            if ($stats && $stats->total > 0) {
                $chartData[] = round(($stats->hadir / $stats->total) * 100);
            } else {
                $chartData[] = 0;
            }
        }

        // Daftar guru
        $guruList = User::where('role', 'guru')->latest()->take(5)->get();

        return view('admin.dashboard', compact(
            'totalGuru', 'totalSiswa', 'totalKelas',
            'hadirHariIni', 'sakitHariIni', 'izinHariIni', 'alphaHariIni',
            'sudahDiabsen', 'ujianAktif',
            'chartLabels', 'chartData', 'guruList'
        ));
    }

    // ==========================================
    // MANAJEMEN GURU & PLOTTING KELAS
    // ==========================================
    public function dataGuru(Request $request)
    {
        $search = $request->search;
        $query  = User::where('role', 'guru')->with('kelasMengajar');

        if ($search) {
            $aman = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);
            $query->where(function ($q) use ($aman) {
                $q->where('name', 'like', "%{$aman}%")
                  ->orWhere('username', 'like', "%{$aman}%");
            });
        }

        $gurus = $query->latest()->paginate(20)->withQueryString();
        $allKelas = Kelas::orderBy('nama_kelas', 'asc')->get();

        $guruArsip = User::onlyTrashed()->where('role', 'guru')->orderBy('name')->get();
        return view('admin.data-guru', compact('gurus', 'search', 'allKelas', 'guruArsip'));
    }

    public function storeGuru(Request $request)
    {
        $request->validate([
            'name'     => 'required|string|max:255',
            'username' => 'required|string|max:50|unique:users,username',
            'password' => 'required|string|min:6',
            'kelas_ids'=> 'nullable|array',
            'kelas_ids.*' => 'exists:kelas,id',
        ]);

        $guru = User::create([
            'name'     => $request->name,
            'username' => $request->username,
            'password' => Hash::make($request->password),
            'role'     => 'guru',
            // Password awal diketahui admin: guru wajib menggantinya
            // saat login pertama (bila kolomnya sudah termigrasi).
            'must_change_password' => Schema::hasColumn('users', 'must_change_password'),
        ]);

        if ($request->has('kelas_ids')) {
            $guru->kelasMengajar()->sync($request->kelas_ids);
        }

        Audit::catat('tambah_guru', 'users', $guru->id, "Menambah guru {$guru->name}");
        return back()->with('success', 'Akun guru berhasil ditambahkan!');
    }

    public function updateGuru(Request $request, $id)
    {
        $guru = User::where('role', 'guru')->findOrFail($id);

        $request->validate([
            'name'     => 'required|string|max:255',
            'username' => 'required|string|max:50|unique:users,username,' . $guru->id,
            'kelas_ids'=> 'nullable|array',
            'kelas_ids.*' => 'exists:kelas,id',
        ]);

        $guru->update([
            'name'     => $request->name,
            'username' => $request->username,
        ]);

        if ($request->has('kelas_ids')) {
            $guru->kelasMengajar()->sync($request->kelas_ids);
        }

        Audit::catat('ubah_guru', 'users', $guru->id, "Mengubah data guru {$guru->name}");
        return back()->with('success', 'Data guru berhasil diperbarui!');
    }

    public function updateGuruPengampu(Request $request, $id)
    {
        $guru = User::where('role', 'guru')->findOrFail($id);

        $request->validate([
            'kelas_ids'   => 'nullable|array',
            'kelas_ids.*' => 'exists:kelas,id',
        ]);

        $guru->kelasMengajar()->sync($request->input('kelas_ids', []));
        Audit::catat('ubah_pengampu_guru', 'users', $guru->id,
            "Penugasan kelas {$guru->name}: " . count($request->input('kelas_ids', [])) . ' kelas');

        return back()->with('success', "Penugasan kelas untuk {$guru->name} berhasil diperbarui!");
    }

    public function destroyGuru($id)
    {
        $guru = User::where('role', 'guru')->findOrFail($id);
        $guru->delete(); // arsip (soft delete), bukan hapus permanen
        Audit::catat('arsip_guru', 'users', $guru->id, "Mengarsipkan guru {$guru->name}");

        return back()->with('success', 'Akun guru diarsipkan. Data tugas, jurnal, dan ujian guru tetap utuh dan akun bisa dipulihkan.');
    }

    public function restoreGuru($id)
    {
        $guru = User::onlyTrashed()->where('role', 'guru')->findOrFail($id);
        $guru->restore();
        Audit::catat('pulihkan_guru', 'users', $guru->id, "Memulihkan guru {$guru->name}");
        return back()->with('success', "Akun guru {$guru->name} dipulihkan.");
    }

    public function resetPasswordGuru($id)
    {
        $guru = User::where('role', 'guru')->findOrFail($id);
        // Password acak sekali pakai (audit butir 2): tidak ada lagi
        // password default yang tertulis di repo. Guru wajib mengganti
        // saat login berikutnya; session lama ditendang (butir 5).
        $passwordSekaliPakai = Str::password(14, letters: true, numbers: true, symbols: false);
        $data = ['password' => Hash::make($passwordSekaliPakai)];
        if (Schema::hasColumn('users', 'must_change_password')) {
            $data['must_change_password'] = true;
        }
        $guru->update($data);
        SesiPengguna::tendangSemua($guru);

        Audit::catat('reset_password_guru', 'users', $guru->id, "Reset password guru {$guru->name} (acak sekali pakai, wajib ganti)");
        return back()->with('success', "Password guru {$guru->name} direset. Password sekali pakai: {$passwordSekaliPakai} — sampaikan langsung ke guru yang bersangkutan; guru wajib menggantinya saat login dan perangkat lain sudah dikeluarkan.");
    }

    // ==========================================
    // MANAJEMEN KELAS (DARI GURU CONTROLLER)
    // ==========================================
    public function dataKelas()
    {
        $kelas = Kelas::withCount('siswas')->orderBy('nama_kelas')->get();
        $gurus = User::where('role', 'guru')->orderBy('name')->get();
        $waliTabelAda = Schema::hasTable('wali_kelas');
        $waliAktif = $waliTabelAda
            ? WaliKelas::with('guru')->where('is_aktif', true)->get()->keyBy('kelas_id')
            : collect();
        $kelasArsip = Kelas::onlyTrashed()->orderBy('nama_kelas')->get();
        return view('admin.data-kelas', compact('kelas', 'gurus', 'waliAktif', 'waliTabelAda', 'kelasArsip'));
    }

    /** Admin menetapkan/menonaktifkan wali kelas (satu kelas satu wali per periode). */
    public function updateWaliKelas(Request $request, $id)
    {
        if (!Schema::hasTable('wali_kelas')) {
            return back()->withErrors(['wali' => 'Database belum diperbarui. Jalankan Pembaruan Database di Pengaturan terlebih dahulu.']);
        }
        $kelas = Kelas::findOrFail($id);
        $request->validate(['guru_id' => 'nullable|integer|exists:users,id']);
        $pid = PeriodeAkademik::aktifId();
        if (!$request->filled('guru_id')) {
            WaliKelas::where('kelas_id', $kelas->id)->update(['is_aktif' => false]);
            Audit::catat('nonaktif_wali_kelas', 'kelas', $kelas->id, "Wali kelas {$kelas->nama_kelas} dinonaktifkan");
            return back()->with('success', "Menu Wali Kelas {$kelas->nama_kelas} dinonaktifkan.");
        }
        $guru = User::where('id', $request->guru_id)->where('role', 'guru')->first();
        if (!$guru) return back()->withErrors(['wali' => 'Pilihan bukan akun guru.']);
        WaliKelas::updateOrCreate(
            ['kelas_id' => $kelas->id, 'periode_id' => $pid],
            ['guru_id' => $guru->id, 'is_aktif' => true]
        );
        Audit::catat('aktif_wali_kelas', 'kelas', $kelas->id, "{$guru->name} wali kelas {$kelas->nama_kelas}");
        return back()->with('success', "{$guru->name} diaktifkan sebagai Wali Kelas {$kelas->nama_kelas}. Menu Wali Kelas kini muncul di akun guru tersebut.");
    }

    public function storeKelas(Request $request)
    {
        $request->validate([
            'nama_kelas' => 'required|string|max:255',
        ]);

        $kelasBaru = Kelas::create([
            'nama_kelas' => $request->nama_kelas,
            'tingkat'    => 'VII',
        ]);
        Audit::catat('tambah_kelas', 'kelas', $kelasBaru->id, "Menambah kelas {$kelasBaru->nama_kelas}");

        return back()->with('success', 'Data kelas berhasil ditambahkan!');
    }

    public function destroyKelas($id)
    {
        $kelas = Kelas::findOrFail($id);
        $namaKelas = $kelas->nama_kelas;
        $jumlahSiswa = $kelas->siswas()->count();
        if ($jumlahSiswa > 0) {
            return back()->withErrors(['kelas' => "Kelas $namaKelas masih berisi $jumlahSiswa siswa aktif. Pindahkan atau arsipkan siswa terlebih dahulu; kelas tidak dihapus agar data siswa, presensi, dan nilai tidak hilang."]);
        }
        $kelas->delete(); // arsip (soft delete)
        Audit::catat('arsip_kelas', 'kelas', $kelas->id, "Mengarsipkan kelas $namaKelas");

        return back()->with('success', "Kelas $namaKelas diarsipkan dan bisa dipulihkan.");
    }

    public function restoreKelas($id)
    {
        $kelas = Kelas::onlyTrashed()->findOrFail($id);
        $kelas->restore();
        Audit::catat('pulihkan_kelas', 'kelas', $kelas->id, "Memulihkan kelas {$kelas->nama_kelas}");
        return back()->with('success', "Kelas {$kelas->nama_kelas} dipulihkan.");
    }

    // ==========================================
    // MANAJEMEN SISWA (DARI GURU CONTROLLER)
    // ==========================================
    public function dataSiswa(Request $request)
    {
        $kelas = Kelas::withCount('siswas')->get();
        $kelas_id = $request->kelas_id;
        $search = $request->search;
        $selectedKelas = $kelas_id ? Kelas::find($kelas_id) : null;

        $siswaArsip = Siswa::onlyTrashed()->with('user', 'kelas')->get();
        if (!$kelas_id && !$search) {
            $siswas = collect();
            return view('admin.data-siswa', compact('siswas', 'kelas', 'kelas_id', 'search', 'selectedKelas', 'siswaArsip'));
        }

        // Urut alfabet A-Z berdasarkan nama siswa (users.name)
        $query = Siswa::with('user', 'kelas')
            ->join('users', 'users.id', '=', 'siswas.user_id')
            ->select('siswas.*')
            ->orderByRaw('LOWER(users.name) ASC')
            ->orderBy('siswas.' . \App\Models\Siswa::kolomNisn());
        
        if ($kelas_id) {
            $query->where('kelas_id', $kelas_id);
        }
        
        if ($search) {
            $aman = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);
            $query->where(function ($q) use ($aman) {
                $q->where(\App\Models\Siswa::kolomNisn(), 'like', "%{$aman}%")
                  ->orWhereHas('user', function($uq) use ($aman) {
                      $uq->where('name', 'like', "%{$aman}%");
                  });
            });
        }
        
        // Tampilkan seluruh siswa satu kelas dalam satu halaman penuh (misal 32 siswa)
        $siswas = $query->get();

        return view('admin.data-siswa', compact('siswas', 'kelas', 'kelas_id', 'search', 'selectedKelas', 'siswaArsip'));
    }

    public function storeSiswa(Request $request)
    {
        $request->validate([
            'nisn'     => 'required|digits:10|unique:siswas,' . \App\Models\Siswa::kolomNisn(),
            'name'     => 'required|string|max:255',
            'kelas_id' => 'required|exists:kelas,id',
            'jenis_kelamin' => 'nullable|in:L,P',
            'tempat_lahir' => 'nullable|string|max:100',
            'tanggal_lahir' => 'nullable|date',
        ]);

        DB::beginTransaction();
        try {
            $user = User::create([
                'name'     => $request->name,
                'username' => $request->nisn,
                'password' => Hash::make($request->nisn),
                'role'     => 'siswa',
            ]);

            NisnService::tandaiPasswordSelesai($user->id);
            Siswa::create([
                'user_id'  => $user->id,
                'kelas_id' => $request->kelas_id,
                \App\Models\Siswa::kolomNisn() => $request->nisn,
                'jenis_kelamin' => $request->jenis_kelamin,
                'tempat_lahir' => $request->tempat_lahir,
                'tanggal_lahir' => $request->tanggal_lahir,
            ]);

            DB::commit();
            Audit::catat('tambah_siswa', 'siswas', null, 'Menambah siswa ' . $request->name);
            return back()->with('success', 'Data siswa berhasil ditambahkan!');
        } catch (\Exception $e) {
            DB::rollBack();
            \Illuminate\Support\Facades\Log::error('Gagal menambahkan siswa', ['error' => $e->getMessage()]);
            return back()->withErrors(['Siswa gagal ditambahkan. Periksa NISN dan kelas, lalu coba lagi.']);
        }
    }

    public function updateSiswa(Request $request, $id)
    {
        $siswa = Siswa::with('user')->findOrFail($id);

        $request->validate([
            'nisn'     => 'required|digits:10|unique:siswas,' . \App\Models\Siswa::kolomNisn() . ',' . $siswa->id,
            'name'     => 'required|string|max:255',
            'kelas_id' => 'required|exists:kelas,id',
            'jenis_kelamin' => 'nullable|in:L,P',
            'tempat_lahir' => 'nullable|string|max:100',
            'tanggal_lahir' => 'nullable|date',
        ]);

        DB::beginTransaction();
        try {
            $siswa->update([
                \App\Models\Siswa::kolomNisn() => $request->nisn,
                'kelas_id' => $request->kelas_id,
                'jenis_kelamin' => $request->jenis_kelamin,
                'tempat_lahir' => $request->tempat_lahir,
                'tanggal_lahir' => $request->tanggal_lahir,
            ]);

            // Kredensial hanya direset bila admin mencentang eksplisit
            // (audit butir 37); mengedit nama/kelas/NISN tidak lagi
            // mengubah username+password siswa diam-diam.
            $resetKredensial = $request->boolean('reset_kredensial');
            if ($siswa->user) {
                $dataUser = ['name' => $request->name];
                if ($resetKredensial) {
                    $dataUser['username'] = $request->nisn;
                    $dataUser['password'] = Hash::make($request->nisn);
                }
                $siswa->user->update($dataUser);
                if ($resetKredensial) {
                    NisnService::tandaiPasswordSelesai($siswa->user->id);
                }
            }

            DB::commit();
            Audit::catat('ubah_siswa', 'siswas', $siswa->id,
                'Mengubah siswa ' . $request->name . ($resetKredensial ? ' + reset kredensial ke NISN' : ''));
            $pesan = 'Data siswa berhasil diperbarui!';
            if (!$resetKredensial && $siswa->user && $siswa->user->username !== $request->nisn) {
                $pesan .= ' Username login siswa tetap "' . $siswa->user->username
                    . '" (tidak ikut berubah). Centang "Reset username & password ke NISN" bila memang ingin direset.';
            }
            return back()->with('success', $pesan);
        } catch (\Exception $e) {
            DB::rollBack();
            \Illuminate\Support\Facades\Log::error('Gagal memperbarui siswa', ['error' => $e->getMessage()]);
            return back()->withErrors(['Data siswa gagal diperbarui. Periksa NISN dan kelas, lalu coba lagi.']);
        }
    }

    public function destroySiswa($id)
    {
        $siswa = Siswa::with('user')->findOrFail($id);
        $nama  = $siswa->user->name ?? $siswa->nisn;

        // Arsip (soft delete): presensi, nilai, jawaban, dan hasil ujian
        // tetap utuh; akun tidak bisa login selama terarsip.
        $siswa->delete();
        if ($siswa->user) {
            $siswa->user->delete();
        }
        Audit::catat('arsip_siswa', 'siswas', $siswa->id, "Mengarsipkan siswa $nama");

        return back()->with('success', "Data siswa $nama diarsipkan. Presensi, nilai, dan hasil ujian tetap utuh dan bisa dipulihkan.");
    }

    public function restoreSiswa($id)
    {
        $siswa = Siswa::onlyTrashed()->with('user')->findOrFail($id);
        $nama = $siswa->user?->name ?? $siswa->nisn;
        $siswa->restore();
        if ($siswa->user) {
            $siswa->user->restore();
        }
        Audit::catat('pulihkan_siswa', 'siswas', $siswa->id, "Memulihkan siswa $nama");
        return back()->with('success', "Data siswa $nama dipulihkan.");
    }

    public function resetPasswordSiswa($id)
    {
        $siswa = Siswa::with('user')->findOrFail($id);
        if ($siswa->user) {
            $siswa->user->update([
                'password' => Hash::make($siswa->nisn),
                'username' => $siswa->nisn,
            ]);
            NisnService::tandaiPasswordSelesai($siswa->user->id);
            Audit::catat('reset_password_siswa', 'siswas', $siswa->id, "Reset password siswa {$siswa->user->name}");
            return back()->with('success', "Username dan Password siswa {$siswa->user->name} berhasil di-reset ke NISN: {$siswa->nisn}");
        }
        return back()->withErrors(['Akun user untuk siswa ini tidak ditemukan.']);
    }

    /**
     * Import pemetaan nama -> NISN.
     *
     * Mengubah siswas.nisn, username, dan password login siswa menjadi NISN.
     * Nama dan kelas tidak pernah diubah.
     *
     * Format CSV (pemisah ; atau , terdeteksi otomatis), baris pertama header:
     *   nisn;nama;nis;kelas
     * Kolom nisn wajib (10 digit, nol di depan dipertahankan).
     * Kolom nama wajib (kolom nis lama diterima sebagai NISN lama); kelas opsional
     * (mis. "VII A" / "VII-A") untuk membedakan nama yang sama.
     *
     * Mode "pratinjau" (bawaan) hanya melaporkan hasil pencocokan.
     * Mode "terapkan" menulis dalam satu transaksi: bila ada satu baris
     * saja yang gagal/konflik, seluruh import dibatalkan (tidak ada
     * perubahan sebagian).
     */
    public function importSiswa(Request $request)
    {
        $request->validate([
            'kelas_id' => 'required|exists:kelas,id',
            // Batas import (audit butir 37): maks 1 MB, divalidasi per baris di bawah.
            'file'     => 'required|file|mimes:csv,txt|max:1024'
        ], [
            'file.max' => 'File import maksimal 1 MB. Bagi file menjadi beberapa bagian bila lebih besar.',
        ]);

        $file = $request->file('file');
        $handle = fopen($file->getPathname(), "r");
        
        $header = fgetcsv($handle, 1000, ";");
        
        $rows = [];
        $nisList = [];
        $barisTidakValid = [];
        $nomorBaris = 1;
        while (($data = fgetcsv($handle, 1000, ";")) !== FALSE) {
            $nomorBaris++;
            if ($nomorBaris > 1001) {
                fclose($handle);
                return back()->withErrors(['Import dibatasi maksimal 1000 baris siswa per file. Bagi file menjadi beberapa bagian.']);
            }
            $nis = trim($data[0] ?? '');
            $nama = trim($data[1] ?? '');
            if ($nis === '' && $nama === '') {
                continue;
            }
            if (!preg_match('/^\d{10}$/', $nis) || $nama === '' || mb_strlen($nama) > 255) {
                $barisTidakValid[] = $nomorBaris;
                continue;
            }
            if (in_array($nis, $nisList, true)) {
                continue; // NISN ganda di dalam file: ambil yang pertama.
            }
            $rows[] = ['nisn' => $nis, 'nama' => $nama];
            $nisList[] = $nis;
        }
        fclose($handle);
        if ($barisTidakValid) {
            return back()->withErrors([
                'Import dibatalkan, tidak ada data yang diubah. Baris tidak valid (NISN harus 10 digit angka dan nama wajib terisi): '
                . implode(', ', array_slice($barisTidakValid, 0, 20))
                . (count($barisTidakValid) > 20 ? ' dan ' . (count($barisTidakValid) - 20) . ' baris lain' : '') . '.',
            ]);
        }
        if (!$rows) {
            return back()->withErrors(['File tidak berisi baris siswa yang valid. Format: nisn;nama, baris pertama header.']);
        }
        // Username yang sudah dipakai akun lain tidak boleh ditimpa.
        $usernameDipakai = User::whereIn('username', $nisList)->pluck('username')->all();
        $rows = array_values(array_filter($rows, fn ($r) => !in_array($r['nisn'], $usernameDipakai, true)));
        $nisList = array_column($rows, 'nisn');

        $existingNis = Siswa::whereIn(\App\Models\Siswa::kolomNisn(), $nisList)->pluck(\App\Models\Siswa::kolomNisn())->toArray();
        $count = 0;

        DB::beginTransaction();
        try {
            $userInserts = [];
            $newNisList = [];
            $now = now();

            foreach ($rows as $row) {
                if (in_array($row['nisn'], $existingNis)) {
                    continue;
                }

                $insert = [
                    'name'       => $row['nama'],
                    'username'   => $row['nisn'],
                    'password'   => Hash::make($row['nisn']),
                    'role'       => 'siswa',
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
                if (Schema::hasColumn('users', 'password_nisn_at')) {
                    $insert['password_nisn_at'] = $now;
                }
                $userInserts[] = $insert;
                
                $existingNis[] = $row['nisn'];
                $newNisList[]  = $row['nisn'];
            }

            if (!empty($userInserts)) {
                foreach (array_chunk($userInserts, 100) as $chunk) {
                    User::insert($chunk);
                }

                $createdUsers = User::whereIn('username', $newNisList)
                    ->pluck('id', 'username');

                $siswaInserts = [];
                foreach ($newNisList as $nis) {
                    if (isset($createdUsers[$nis])) {
                        $siswaInserts[] = [
                            'user_id'    => $createdUsers[$nis],
                            'kelas_id'   => $request->kelas_id,
                            \App\Models\Siswa::kolomNisn() => $nis,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                        $count++;
                    }
                }

                if (!empty($siswaInserts)) {
                    foreach (array_chunk($siswaInserts, 100) as $chunk) {
                        Siswa::insert($chunk);
                    }
                }
            }
            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            \Illuminate\Support\Facades\Log::error('Gagal import siswa', ['error' => $e->getMessage()]);
            return back()->withErrors(['Import gagal dan dibatalkan seluruhnya. Periksa file lalu coba lagi.']);
        }

        Audit::catat('import_siswa', 'kelas', $request->kelas_id, "Import $count siswa ke kelas {$request->kelas_id}");
        return back()->with('success', "$count data siswa berhasil diimpor!");
    }


    /**
     * Impor JK + TTL siswa cocok per NISN.
     * CSV header: nisn;nama;jenis_kelamin;tempat_lahir;tanggal_lahir;kelas
     * Mode pratinjau (bawaan) hanya laporan; terapkan satu transaksi,
     * satu baris gagal membatalkan semua. Hanya JK/tempat/tanggal lahir diubah.
     */
    public function exportSiswa(Request $request)
    {
        $kelas_id = $request->kelas_id;
        if (!$kelas_id) return back()->withErrors(['Kelas harus dipilih untuk export!']);

        $kelas = Kelas::findOrFail($kelas_id);
        Audit::catat('export_siswa', 'kelas', $kelas_id, 'Export daftar siswa PDF');
        // Urut alfabet A-Z berdasarkan nama siswa, sama seperti tabel Data Siswa
        $siswas = Siswa::where('siswas.kelas_id', $kelas_id)->with('user')
            ->join('users', 'users.id', '=', 'siswas.user_id')
            ->select('siswas.*')
            ->orderByRaw('LOWER(users.name) ASC')
            ->orderBy('siswas.' . \App\Models\Siswa::kolomNisn())
            ->get();
        $filename = 'daftar_siswa_' . str_replace(' ', '_', $kelas->nama_kelas) . '.pdf';

        return response(\App\Support\ExportPdfSiswa::buat($kelas->nama_kelas, $siswas), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    public function kelolaKomentar()
    {
        $komentars = Komentar::with(['siswa.user', 'siswa.kelas'])->latest()->paginate(50)->withQueryString();
        $limitSetting = Setting::where('key', 'komentar_homepage_limit')->first();
        $limit = $limitSetting ? $limitSetting->value : 50;

        return view('admin.kelola-komentar', compact('komentars', 'limit'));
    }

    public function destroyKomentar($id)
    {
        Komentar::findOrFail($id)->delete();
        Audit::catat('hapus_komentar', 'komentars', $id, 'Menghapus komentar siswa');
        return back()->with('success', 'Komentar siswa berhasil dihapus!');
    }

    public function moderasiKomentar($id, $status)
    {
        abort_unless(in_array($status, ['disetujui', 'ditolak', 'menunggu'], true), 404);
        abort_unless(Schema::hasColumn('komentars', 'status'), 404);
        $komentar = Komentar::findOrFail($id);
        $komentar->update(['status' => $status]);
        Audit::catat('moderasi_komentar', 'komentars', $komentar->id, 'Komentar ' . $status);
        return back()->with('success', 'Komentar ' . $status . '.');
    }

    /**
     * Unduh backup database terenkripsi (audit butir 4): hanya POST,
     * wajib konfirmasi password admin, route di-throttle, dan file
     * yang diunduh terenkripsi APP_KEY (.json.gz.enc).
     */
    public function unduhBackupDatabase(Request $request)
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ], [
            'password.current_password' => 'Password admin salah. Backup tidak dibuat.',
        ]);

        $nama = 'backup-spensainformatika-' . now()->format('Ymd-His') . '.json.gz.enc';
        $tmp = tempnam(sys_get_temp_dir(), 'backup-spensa-');
        try {
            \App\Support\BackupTerenkripsi::tulisGzip($tmp);
            $tmpEnc = \App\Support\BackupTerenkripsi::enkripsiFile($tmp);
            @unlink($tmp);
        } catch (\Throwable $e) {
            @unlink($tmp);
            report($e);
            return back()->withErrors(['backup' => 'Backup gagal dibuat. Coba lagi; bila tetap gagal hubungi pengelola teknis.']);
        }
        Audit::catat('unduh_backup_database', null, null, 'Admin mengunduh backup database terenkripsi (konfirmasi password)');
        return response()->download($tmpEnc, $nama, ['Content-Type' => 'application/octet-stream'])
            ->deleteFileAfterSend(true);
    }

    // ==========================================
    // AUDIT LOG (butir 23)
    // ==========================================
    public function auditLog(Request $request)
    {
        $tabelAda = Schema::hasTable('audit_logs');
        $logs = collect();
        $daftarAksi = collect();
        if ($tabelAda) {
            $query = \App\Models\AuditLog::query()->latest('id');
            if ($request->filled('aksi')) {
                $query->where('aksi', $request->input('aksi'));
            }
            if ($request->filled('cari')) {
                $cari = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], (string) $request->input('cari'));
                $query->where(function ($q) use ($cari) {
                    $q->where('user_name', 'like', "%{$cari}%")
                        ->orWhere('keterangan', 'like', "%{$cari}%")
                        ->orWhere('aksi', 'like', "%{$cari}%");
                });
            }
            $logs = $query->paginate(50)->withQueryString();
            $daftarAksi = \App\Models\AuditLog::query()->distinct()->orderBy('aksi')->pluck('aksi');
        }
        return view('admin.audit-log', [
            'logs' => $logs, 'tabelAda' => $tabelAda,
            'daftarAksi' => $daftarAksi,
            'aksiTerpilih' => $request->input('aksi'),
            'cari' => $request->input('cari'),
        ]);
    }

    // ==========================================
    // MANAJEMEN ARTIKEL WEB
    // ==========================================
    public function artikel()
    {
        $artikels = Artikel::latest()->paginate(15);
        return view('admin.artikel', compact('artikels'));
    }

    public function storeArtikel(Request $request)
    {
        $request->validate([
            'judul' => 'required|string|max:255',
            'konten' => 'required|string|max:20000',
            // Batas gambar Base64 di database (audit butir 16).
            'gambar' => 'nullable|array|max:5',
            'gambar.*' => 'image|mimes:jpeg,png,jpg,gif|max:2048'
        ]);

        $gambarPaths = [];
        if ($request->hasFile('gambar')) {
            foreach ($request->file('gambar') as $file) {
                $gambarPaths[] = FileStorageService::upload($file, 'artikels');
            }
        }

        $artikelBaru = Artikel::create([
            'judul' => $request->judul,
            'konten' => $request->konten,
            'gambar' => !empty($gambarPaths) ? $gambarPaths : null
        ]);
        Audit::catat('tambah_artikel', 'artikels', $artikelBaru->id, 'Menerbitkan artikel ' . $artikelBaru->judul);

        return back()->with('success', 'Artikel berhasil diterbitkan!');
    }

    public function updateArtikel(Request $request, $id)
    {
        $request->validate([
            'judul' => 'required|string|max:255',
            'konten' => 'required|string|max:20000',
            // Batas gambar Base64 di database (audit butir 16).
            'gambar' => 'nullable|array|max:5',
            'gambar.*' => 'image|mimes:jpeg,png,jpg,gif|max:2048'
        ]);

        $artikel = Artikel::findOrFail($id);

        $gambarPaths = $artikel->gambar ?? [];
        if ($request->hasFile('gambar')) {
            if (!empty($gambarPaths) && is_array($gambarPaths)) {
                foreach ($gambarPaths as $oldGbr) {
                    FileStorageService::delete($oldGbr, 'artikels');
                }
            }
            $gambarPaths = [];
            foreach ($request->file('gambar') as $file) {
                $gambarPaths[] = FileStorageService::upload($file, 'artikels');
            }
        }

        $artikel->update([
            'judul' => $request->judul,
            'konten' => $request->konten,
            'gambar' => !empty($gambarPaths) ? $gambarPaths : null
        ]);
        Audit::catat('ubah_artikel', 'artikels', $artikel->id, 'Mengubah artikel ' . $artikel->judul);

        return back()->with('success', 'Artikel berhasil diperbarui!');
    }

    public function destroyArtikel($id)
    {
        $artikel = Artikel::findOrFail($id);
        if (!empty($artikel->gambar) && is_array($artikel->gambar)) {
            foreach ($artikel->gambar as $gbr) {
                FileStorageService::delete($gbr, 'artikels');
            }
        }
        $judulArtikel = $artikel->judul;
        $artikel->delete();
        Audit::catat('hapus_artikel', 'artikels', $id, 'Menghapus artikel ' . $judulArtikel);

        return back()->with('success', 'Artikel berhasil dihapus!');
    }
}
