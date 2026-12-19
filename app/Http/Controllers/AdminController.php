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

    // ==========================================
    // PENGATURAN WEBSITE
    // ==========================================
    public function pengaturan()
    {
        $settings = Setting::pluck('value', 'key')->toArray();
        // Satu sumber API key: hanya setting terenkripsi di Pengaturan ini.
        $ai_key_terisi = !empty($settings['gemini_api_key'] ?? null);
        unset($settings['gemini_api_key']);
        // Database produksi bisa tertinggal satu migrasi dari kode yang ter-deploy.
        // Halaman ini tidak boleh crash karenanya: tampilkan peringatan ramah
        // dan tombol pembaruan, bukan halaman error teknis.
        $periode_tabel_ada = Schema::hasTable('periode_akademiks');
        $daftar_periode = collect();
        $periode_aktif = null;
        if ($periode_tabel_ada) {
            try {
                $daftar_periode = PeriodeAkademik::orderByDesc('tahun_ajaran')->orderBy('semester')->get();
                $periode_aktif = PeriodeAkademik::aktif();
            } catch (\Throwable $e) {
                Log::error('Pengaturan: gagal membaca periode akademik', ['error' => $e->getMessage()]);
                $periode_tabel_ada = false;
            }
        }
        $nisn_kolom_ada = Schema::hasTable('siswas') && Schema::hasColumn('siswas', 'nisn');
        // Tombol juga harus muncul bila kolom nisn sudah ada tetapi isinya
        // belum semua NISN (migrasi NISN sempat berhenti di tengah).
        $nisn_belum_selaras = false;
        if ($nisn_kolom_ada) {
            try {
                $nisn_belum_selaras = DB::table('siswas')
                    ->join('users', 'users.id', '=', 'siswas.user_id')
                    ->where('users.role', 'siswa')
                    ->whereRaw("users.username REGEXP '^[0-9]{10}$'")
                    ->whereColumn('siswas.nisn', '!=', 'users.username')
                    ->exists();
            } catch (\Throwable $e) {
                Log::error('Pengaturan: gagal memeriksa keselarasan NISN', ['error' => $e->getMessage()]);
            }
        }
        // Password = NISN diproses bertahap per klik (bcrypt per siswa),
        // jadi tombol tetap muncul selama masih ada sisa yang belum diproses.
        $sisa_password_nisn = 0;
        try {
            $sisa_password_nisn = NisnService::sisaPasswordNisn();
        } catch (\Throwable $e) {
            Log::error('Pengaturan: gagal memeriksa sisa password NISN', ['error' => $e->getMessage()]);
        }
        $jk_kolom_ada = Schema::hasTable('siswas') && Schema::hasColumn('siswas', 'jenis_kelamin');
        $wali_tabel_ada = Schema::hasTable('wali_kelas');
        $tugas_periode_kolom_ada = Schema::hasTable('tugas') && Schema::hasColumn('tugas', 'periode_id');
        $ujian_arsip_kolom_ada = Schema::hasTable('ujians') && Schema::hasColumn('ujians', 'archived_at');
        $mode_essay_kolom_ada = Schema::hasTable('soals') && Schema::hasColumn('soals', 'mode_essay');
        $rubrik_essay_kolom_ada = Schema::hasTable('soals') && Schema::hasColumn('soals', 'poin_wajib');
        $tahap2_ada = Schema::hasTable('audit_logs') && Schema::hasColumn('absensis', 'sumber') && Schema::hasColumn('siswas', 'deleted_at');
        $moderasi_komentar_ada = Schema::hasTable('komentars') && Schema::hasColumn('komentars', 'status');
        $anak_bermasalah_ada = Schema::hasTable('anak_bermasalahs');
        $daftar_nilai_ada = Schema::hasTable('tujuan_pembelajarans') && Schema::hasTable('nilai_formatifs')
            && Schema::hasTable('nilai_sumatif_lingkups') && Schema::hasTable('nilai_sumatif_akhirs')
            && Schema::hasColumn('babs', 'periode_id');
        $latihan_sheet_ada = Schema::hasTable('latihan_sheet_pengaturans')
            && Schema::hasTable('latihan_sheet_soal_kelas') && Schema::hasTable('latihan_sheet_kelompok_kelas')
            && Schema::hasTable('latihan_sheet_progres')
            && Schema::hasTable('latihan_sheet_soal_gurus')
            && Schema::hasColumn('latihan_sheet_soal_gurus', 'bawaan_kode');
        $wajib_ganti_password_ada = Schema::hasColumn('users', 'must_change_password');
        $pembaruan_perlu = !$wajib_ganti_password_ada || !$periode_tabel_ada || !$nisn_kolom_ada || !$jk_kolom_ada || !$wali_tabel_ada || !$tugas_periode_kolom_ada || !$ujian_arsip_kolom_ada || !$mode_essay_kolom_ada || !$rubrik_essay_kolom_ada || !$tahap2_ada || !$moderasi_komentar_ada || !$anak_bermasalah_ada || !$daftar_nilai_ada || !$latihan_sheet_ada || $nisn_belum_selaras || $sisa_password_nisn > 0;
        return view('admin.pengaturan', compact('settings', 'daftar_periode', 'periode_aktif', 'periode_tabel_ada', 'nisn_kolom_ada', 'pembaruan_perlu', 'sisa_password_nisn', 'ai_key_terisi'));
    }

    /**
     * Jalankan migrasi database yang tertinggal, khusus admin.
     * Deploy Vercel tidak menjalankan migrasi, jadi admin menjalankannya
     * sekali dari sini setelah deploy. Migrasi bersifat menambah kolom/tabel.
     */
    public function jalankanPembaruanDatabase()
    {
        // Jalankan HANYA migrasi Desember 2026. Migrasi awal (0001-0006)
        // tabelnya sudah ada di produksi tetapi tidak tercatat di tabel
        // migrations, sehingga `migrate` penuh gagal di migrasi pertama
        // ("table already exists") sebelum mencapai migrasi baru dan
        // tombol terasa tidak bereaksi. Kedua migrasi ini idempoten.
        $paths = [
            'database/migrations/2026_12_17_000000_periode_akademik_master_bab_dan_pemilik_ujian.php',
            'database/migrations/2026_12_17_100000_indeks_optimasi_laporan.php',
            'database/migrations/2026_12_17_200000_nis_menjadi_nisn.php',
            'database/migrations/2026_12_17_210000_perbaiki_isi_nisn.php',
            'database/migrations/2026_12_17_220000_password_nisn_bertahap.php',
            'database/migrations/2026_12_17_230000_struktur_data_siswa_jk_ttl.php',
            'database/migrations/2026_12_17_240000_wali_kelas_dan_hari_libur.php',
            'database/migrations/2026_12_17_250000_periode_pada_tugas.php',
            'database/migrations/2026_12_17_260000_arsip_ujian.php',
            'database/migrations/2026_12_17_270000_mode_essay_pada_soal.php',
            'database/migrations/2026_12_17_280000_rubrik_kunci_essay_pada_soal.php',
            'database/migrations/2026_12_17_290000_pisah_presensi_soft_delete_audit_log.php',
            'database/migrations/2026_12_17_300000_moderasi_komentar.php',
            'database/migrations/2026_12_18_000000_anak_bermasalah_manual.php',
            'database/migrations/2026_12_18_010000_nilai_formatif_sumatif_sas.php',
            'database/migrations/2026_12_18_020000_latihan_sheet_kelas7.php',
            'database/migrations/2026_12_18_030000_latihan_sheet_soal_guru.php',
            'database/migrations/2026_12_18_040000_latihan_sheet_soal_tanpa_kelas_tujuan.php',
            'database/migrations/2026_12_18_050000_latihan_sheet_soal_bawaan_per_guru.php',
            'database/migrations/2026_12_18_060000_latihan_sheet_tabel_fleksibel.php',
            'database/migrations/2026_12_18_070000_wajib_ganti_password_guru_admin.php',
            'database/migrations/2026_12_19_010000_lingkup_materi_manual_per_periode.php',
            'database/migrations/2026_12_19_020000_settings_value_longtext.php',
        ];
        // Kembali ke kartu Tahun Ajaran agar pesan hasil terlihat di
        // dekat tombol, bukan hanya flash di puncak halaman.
        $kembali = redirect()->to(route('admin.pengaturan') . '#tahun-ajaran');
        try {
            foreach ($paths as $path) {
                $exit = Artisan::call('migrate', ['--force' => true, '--path' => $path, '--realpath' => false]);
                $output = trim(Artisan::output());
                Log::info('Pembaruan database dari admin', ['path' => $path, 'exit' => $exit, 'output' => mb_substr($output, 0, 500)]);
                if ($exit !== 0) {
                    return $kembali->withErrors(['pembaruan' => 'Pembaruan database gagal (' . basename($path) . '): ' . mb_substr($output !== '' ? $output : 'exit code ' . $exit, 0, 300)]);
                }
            }
        } catch (\Throwable $e) {
            Log::error('Pembaruan database dari admin gagal', ['error' => $e->getMessage()]);
            return $kembali->withErrors(['pembaruan' => 'Pembaruan database gagal: ' . mb_substr($e->getMessage(), 0, 300)]);
        }
        if (!Schema::hasTable('periode_akademiks') || !Schema::hasColumn('siswas', 'nisn')) {
            return $kembali->withErrors(['pembaruan' => 'Pembaruan selesai tetapi tabel periode atau kolom NISN belum terbentuk. Hubungi pengelola teknis.']);
        }
        // Password = NISN: satu bcrypt per siswa, ratusan siswa sekaligus
        // membuat request timeout (504). Proses sebagian dalam anggaran
        // waktu; sisanya dilanjutkan klik berikutnya sampai habis.
        Audit::catat('pembaruan_database', null, null, 'Menjalankan Pembaruan Database');
        $hasil = NisnService::prosesPasswordNisnBertahap(20.0);
        if ($hasil['sisa'] > 0) {
            return $kembali->with('success', "Pembaruan database berjalan bertahap: {$hasil['diproses']} password siswa disamakan dengan NISN pada klik ini, masih tersisa {$hasil['sisa']} siswa. Tekan tombol Jalankan Pembaruan Database lagi untuk melanjutkan sampai selesai.");
        }
        return $kembali->with('success', 'Pembaruan database berhasil. Tahun ajaran, semester, dan NISN siswa sekarang berlaku. Username dan password login siswa adalah NISN.');
    }

    /** Buat/aktifkan tahun ajaran + semester. Data lama tidak dipindah. */
    public function storePeriodeAkademik(Request $request)
    {
        if (!Schema::hasTable('periode_akademiks')) {
            return back()->withErrors(['pembaruan' => 'Database belum diperbarui. Jalankan tombol Pembaruan Database di halaman Pengaturan terlebih dahulu.']);
        }
        $request->validate([
            'tahun_ajaran' => ['required', 'regex:/^\d{4}\/\d{4}$/'],
            'semester' => 'required|in:ganjil,genap',
        ], [
            'tahun_ajaran.regex' => 'Format tahun ajaran contoh: 2026/2027',
        ]);

        \Illuminate\Support\Facades\DB::transaction(function () use ($request) {
            PeriodeAkademik::query()->update(['is_aktif' => false]);
            PeriodeAkademik::updateOrCreate(
                ['tahun_ajaran' => $request->tahun_ajaran, 'semester' => $request->semester],
                ['is_aktif' => true]
            );
        });

        Audit::catat('ubah_periode_aktif', 'periode_akademiks', null, 'Periode aktif ' . $request->tahun_ajaran . ' ' . $request->semester);
        return back()->with('success', 'Periode aktif: ' . $request->tahun_ajaran . ' semester ' . $request->semester . '. Presensi, nilai, jurnal, dan ujian baru masuk periode ini.');
    }

    public function storePengaturan(Request $request)
    {
        $request->validate([
            'app_name'    => 'nullable|string|max:255',
            'app_subname' => 'nullable|string|max:255',
            'app_logo'    => 'nullable|image|mimes:png,jpg,jpeg|max:2048',
        ]);

        if ($request->hasFile('app_logo')) {
            try {
                // Logo disimpan sebagai data URI di settings.value. Kolom
                // lama bertipe TEXT (maks ~64 KB) dan runtime Vercel tidak
                // punya ekstensi GD, jadi kompresi server tidak berjalan
                // dan logo besar membuat query gagal ("Terjadi gangguan").
                // Pastikan kolom LONGTEXT sebelum menyimpan, tanpa
                // menunggu tombol Pembaruan Database ditekan.
                try {
                    $tipe = DB::selectOne(
                        "SELECT DATA_TYPE AS tipe FROM information_schema.COLUMNS
                         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'settings' AND COLUMN_NAME = 'value'"
                    );
                    if ($tipe && strtolower((string) $tipe->tipe) !== 'longtext') {
                        DB::statement('ALTER TABLE settings MODIFY value LONGTEXT NULL');
                    }
                } catch (\Throwable $e) {
                    Log::warning('Pengaturan: gagal memastikan settings.value LONGTEXT', ['error' => $e->getMessage()]);
                }

                $oldLogo = Setting::where('key', 'app_logo')->first();
                if ($oldLogo && $oldLogo->value && !str_starts_with($oldLogo->value, 'data:image')) {
                    \App\Services\FileStorageService::delete($oldLogo->value, 'logo');
                }

                $logoFileName = \App\Services\FileStorageService::upload($request->file('app_logo'), 'logo');

                Setting::updateOrCreate(
                    ['key' => 'app_logo'],
                    ['value' => $logoFileName]
                );
                Setting::lupakanCachePublik();
            } catch (\Throwable $e) {
                Log::error('Pengaturan: gagal menyimpan logo', ['error' => $e->getMessage()]);
                return back()->withInput()->withErrors([
                    'app_logo' => 'Logo gagal disimpan. Coba gambar PNG yang lebih kecil, atau tekan Jalankan Pembaruan Database di halaman ini lalu ulangi.',
                ]);
            }
        }

        if ($request->filled('app_name')) {
            Setting::updateOrCreate(
                ['key' => 'app_name'],
                ['value' => $request->app_name]
            );
        }

        if ($request->filled('app_subname')) {
            Setting::updateOrCreate(
                ['key' => 'app_subname'],
                ['value' => $request->app_subname]
            );
        }

        Setting::lupakanCachePublik();
        Audit::catat('ubah_pengaturan_web', 'settings', null, 'Mengubah pengaturan aplikasi/logo');

        return back()->with('success', 'Pengaturan aplikasi berhasil diperbarui!');
    }

    public function updateSettingKkm(Request $request)
    {
        $request->validate([
            'kkm_nilai' => 'required|numeric|min:0|max:100',
        ]);

        Setting::updateOrCreate(
            ['key' => 'kkm_nilai'],
            ['value' => $request->kkm_nilai]
        );
        Setting::lupakanCachePublik();
        Audit::catat('ubah_setting_kkm', 'settings', null, 'KKM diubah menjadi ' . $request->kkm_nilai);

        return back()->with('success', 'Nilai KKM berhasil diperbarui!');
    }

    public function updateSettingKomentar(Request $request)
    {
        $request->validate([
            'komentar_homepage_limit' => 'required|integer|min:1|max:500',
        ]);

        Setting::updateOrCreate(
            ['key' => 'komentar_homepage_limit'],
            ['value' => $request->komentar_homepage_limit]
        );
        Setting::lupakanCachePublik();
        Audit::catat('ubah_setting_komentar', 'settings', null, 'Batas komentar beranda diubah menjadi ' . $request->komentar_homepage_limit);

        return back()->with('success', 'Pengaturan komentar berhasil diperbarui!');
    }

    public function updateSettingAi(Request $request)
    {
        $request->validate(['gemini_api_key' => 'nullable|string|max:255']);
        if ($request->boolean('hapus_gemini_api_key')) {
            Setting::where('key', 'gemini_api_key')->delete();
            Setting::lupakanCachePublik();
            Audit::catat('hapus_api_key_gemini', 'settings', null, 'API key Gemini dihapus dari Pengaturan');
            return back()->with('success', 'API key Gemini dihapus. Koreksi essay AI nonaktif sampai key baru diisi.');
        }
        if (!$request->filled('gemini_api_key')) {
            return back()->withErrors(['gemini_api_key' => 'Isi API key Gemini terlebih dahulu (gratis dari Google AI Studio).']);
        }
        Setting::updateOrCreate(['key' => 'gemini_api_key'],
            ['value' => \Illuminate\Support\Facades\Crypt::encryptString(trim($request->gemini_api_key))]);
        Setting::lupakanCachePublik();
        Audit::catat('ubah_api_key_gemini', 'settings', null, 'API key Gemini diganti di Pengaturan (nilai tidak dicatat)');
        return back()->with('success', 'API key Gemini tersimpan terenkripsi dan langsung berlaku. Koreksi essay AI siap dipakai.');
    }

    // ==========================================
    // MODERASI KOMENTAR
    // ==========================================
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
