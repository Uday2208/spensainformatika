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
use App\Services\FileStorageService;
use App\Services\NisnService;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use App\Support\Laporan;
use App\Models\JurnalMengajar;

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
        $hadirHariIni = Absensi::where('tanggal', $today)->where('status', 'hadir')->count();
        $sakitHariIni = Absensi::where('tanggal', $today)->where('status', 'sakit')->count();
        $izinHariIni  = Absensi::where('tanggal', $today)->where('status', 'izin')->count();
        $alphaHariIni = Absensi::where('tanggal', $today)->where('status', 'alpha')->count();
        $sudahDiabsen = Absensi::where('tanggal', $today)->exists();

        // Ujian aktif
        $ujianAktif = 0;
        if (Schema::hasTable('ujians')) {
            $ujianAktif = Ujian::where('status', 'aktif')->count();
        }

        // Data grafik kehadiran 7 hari terakhir
        $startDate = now()->subDays(6)->toDateString();
        $agregasi7Hari = Absensi::whereBetween('tanggal', [$startDate, $today])
            ->selectRaw('tanggal, count(*) as total, sum(case when status = "hadir" then 1 else 0 end) as hadir')
            ->groupBy('tanggal')
            ->get()
            ->keyBy('tanggal');

        $chartLabels = [];
        $chartData   = [];
        for ($i = 6; $i >= 0; $i--) {
            $dateObj = now()->subDays($i);
            $dateStr = $dateObj->toDateString();
            $chartLabels[] = $dateObj->translatedFormat('D, d M');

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
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%$search%")
                  ->orWhere('username', 'like', "%$search%");
            });
        }

        $gurus = $query->latest()->paginate(20)->withQueryString();
        $allKelas = Kelas::orderBy('nama_kelas', 'asc')->get();

        return view('admin.data-guru', compact('gurus', 'search', 'allKelas'));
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
        ]);

        if ($request->has('kelas_ids')) {
            $guru->kelasMengajar()->sync($request->kelas_ids);
        }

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

        return back()->with('success', "Penugasan kelas untuk {$guru->name} berhasil diperbarui!");
    }

    public function destroyGuru($id)
    {
        $guru = User::where('role', 'guru')->findOrFail($id);
        $guru->delete();

        return back()->with('success', 'Akun guru berhasil dihapus!');
    }

    public function resetPasswordGuru($id)
    {
        $guru = User::where('role', 'guru')->findOrFail($id);
        $defaultPassword = 'guru123';
        $guru->update([
            'password' => Hash::make($defaultPassword),
        ]);

        return back()->with('success', "Password guru {$guru->name} berhasil direset ke: {$defaultPassword}");
    }

    // ==========================================
    // MANAJEMEN KELAS (DARI GURU CONTROLLER)
    // ==========================================
    public function dataKelas()
    {
        $kelas = Kelas::all();
        return view('admin.data-kelas', compact('kelas'));
    }

    public function storeKelas(Request $request)
    {
        $request->validate([
            'nama_kelas' => 'required|string|max:255',
        ]);

        Kelas::create([
            'nama_kelas' => $request->nama_kelas,
            'tingkat'    => 'VII',
        ]);

        return back()->with('success', 'Data kelas berhasil ditambahkan!');
    }

    public function destroyKelas($id)
    {
        $kelas = Kelas::findOrFail($id);
        $namaKelas = $kelas->nama_kelas;

        // Cascade: menghapus siswa, absensi, nilai, dll yang terkait
        $kelas->delete();

        return back()->with('success', "Kelas $namaKelas beserta seluruh data siswa di dalamnya berhasil dihapus!");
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

        if (!$kelas_id && !$search) {
            $siswas = collect();
            return view('admin.data-siswa', compact('siswas', 'kelas', 'kelas_id', 'search', 'selectedKelas'));
        }

        $query = Siswa::with('user', 'kelas')
            ->orderByRaw('CAST(' . \App\Models\Siswa::kolomNisn() . ' AS UNSIGNED) ASC');
        
        if ($kelas_id) {
            $query->where('kelas_id', $kelas_id);
        }
        
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where(\App\Models\Siswa::kolomNisn(), 'like', "%{$search}%")
                  ->orWhereHas('user', function($uq) use ($search) {
                      $uq->where('name', 'like', "%{$search}%");
                  });
            });
        }
        
        // Tampilkan seluruh siswa satu kelas dalam satu halaman penuh (misal 32 siswa)
        $siswas = $query->get();
        
        return view('admin.data-siswa', compact('siswas', 'kelas', 'kelas_id', 'search', 'selectedKelas'));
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
            return back()->with('success', 'Data siswa berhasil ditambahkan!');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['Gagal menambahkan siswa: ' . $e->getMessage()]);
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

            if ($siswa->user) {
                $siswa->user->update([
                    'name'     => $request->name,
                    'username' => $request->nisn,
                    'password' => Hash::make($request->nisn),
                ]);
                NisnService::tandaiPasswordSelesai($siswa->user->id);
            }

            DB::commit();
            return back()->with('success', 'Data siswa berhasil diperbarui!');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['Gagal memperbarui siswa: ' . $e->getMessage()]);
        }
    }

    public function destroySiswa($id)
    {
        $siswa = Siswa::with('user')->findOrFail($id);
        $nama  = $siswa->user->name ?? $siswa->nisn;

        // Menghapus user akan otomatis menghapus siswa karena foreign key cascade
        if ($siswa->user) {
            $siswa->user->delete();
        } else {
            $siswa->delete();
        }

        return back()->with('success', "Data siswa $nama berhasil dihapus!");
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
    public function importNisn(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:csv,txt|max:1024',
            'mode' => 'nullable|in:pratinjau,terapkan',
        ]);

        $terapkan = $request->input('mode') === 'terapkan';
        $parsed = $this->parseCsvNisn($request->file('file')->getPathname());

        if (isset($parsed['error'])) {
            return back()->withErrors(['nisn' => $parsed['error']])
                ->with('nisn_report', ['mode' => $terapkan ? 'terapkan' : 'pratinjau', 'rows' => []]);
        }

        $rows = $parsed['rows'];
        if (count($rows) > 1000) {
            return back()->withErrors(['nisn' => 'Maksimal 1000 baris per import. Pecah file per kelas.']);
        }

        // Indeks siswa yang ada: per NISN/username dan per nama ternormalisasi.
        $siswas = Siswa::with(['user:id,name,username,role', 'kelas:id,nama_kelas'])
            ->whereHas('user', fn ($q) => $q->where('role', 'siswa'))
            ->get();
        $byNis = [];
        $byNama = [];
        foreach ($siswas as $s) {
            $byNis[(string) $s->nisn] = $s;
            if ($s->user) $byNis[(string) $s->user->username] = $s;
            $byNama[$this->normalisasiNama($s->user->name ?? '')][] = $s;
        }
        // Username yang sudah dipakai akun mana pun (termasuk guru/admin).
        $usernameDipakai = User::pluck('id', 'username');

        $report = [];
        $rencana = []; // user_id => nisn
        $nisnDiFile = [];
        $targetDiFile = [];
        $gagal = 0;

        foreach ($rows as $i => $row) {
            $no = $i + 2; // nomor baris di file (header = baris 1)
            $nisn = $row['nisn'];
            $label = $row['nama'] !== '' ? $row['nama'] : ('NISN ' . $row['nis']);
            $catat = function (string $status, string $pesan) use (&$report, $no, $label, $nisn) {
                $report[] = [
                    'baris' => $no,
                    'nama' => $label,
                    'nisn' => '******' . substr($nisn, -4),
                    'status' => $status,
                    'pesan' => $pesan,
                ];
            };

            if (!preg_match('/^\d{10}$/', $nisn)) {
                $catat('gagal', 'NISN harus tepat 10 digit angka.');
                $gagal++;
                continue;
            }
            if (isset($nisnDiFile[$nisn])) {
                $catat('gagal', 'NISN duplikat di dalam file (baris ' . $nisnDiFile[$nisn] . ').');
                $gagal++;
                continue;
            }
            $nisnDiFile[$nisn] = $no;

            // Cari siswa: NISN lama lebih dulu, lalu nama (+kelas bila diisi).
            $siswa = null;
            if ($row['nis'] !== '') {
                $siswa = $byNis[$row['nis']] ?? null;
                if (!$siswa) {
                    $catat('gagal', 'NISN lama tidak ditemukan di database.');
                    $gagal++;
                    continue;
                }
                if ($row['nama'] !== ''
                    && $this->normalisasiNama($siswa->user->name ?? '') !== $this->normalisasiNama($row['nama'])) {
                    $catat('gagal', 'Nama tidak cocok dengan NISN tersebut (database: ' . ($siswa->user->name ?? '-') . ').');
                    $gagal++;
                    continue;
                }
            } else {
                $kandidat = $byNama[$this->normalisasiNama($row['nama'])] ?? [];
                if ($row['kelas'] !== '') {
                    $kelasNorm = $this->normalisasiKelas($row['kelas']);
                    $kandidat = array_values(array_filter(
                        $kandidat,
                        fn ($s) => $this->normalisasiKelas($s->kelas->nama_kelas ?? '') === $kelasNorm
                    ));
                }
                if (count($kandidat) === 0) {
                    $catat('gagal', 'Nama tidak ditemukan' . ($row['kelas'] !== '' ? ' di kelas ' . $row['kelas'] : '') . '.');
                    $gagal++;
                    continue;
                }
                if (count($kandidat) > 1) {
                    $catat('gagal', 'Nama ambigu (' . count($kandidat) . ' siswa sama). Tambahkan kolom nis (NISN lama) atau kelas.');
                    $gagal++;
                    continue;
                }
                $siswa = $kandidat[0];
            }

            if (!$siswa->user) {
                $catat('gagal', 'Siswa tidak punya akun login.');
                $gagal++;
                continue;
            }
            if (isset($targetDiFile[$siswa->user_id])) {
                $catat('gagal', 'Siswa yang sama muncul dua kali di file (baris ' . $targetDiFile[$siswa->user_id] . ').');
                $gagal++;
                continue;
            }
            $targetDiFile[$siswa->user_id] = $no;

            if ((string) $siswa->user->username === $nisn && (string) $siswa->nisn === $nisn) {
                $catat('tetap', 'Username sudah NISN, tidak berubah.');
                continue;
            }
            $pemilik = $usernameDipakai[$nisn] ?? null;
            if ($pemilik !== null && (int) $pemilik !== (int) $siswa->user_id) {
                $catat('gagal', 'NISN sudah dipakai sebagai username akun lain.');
                $gagal++;
                continue;
            }

            $rencana[(int) $siswa->id] = $nisn;
            $catat($terapkan ? 'diubah' : 'siap', $terapkan
                ? 'NISN, username, dan password login diubah menjadi NISN.'
                : 'Cocok. NISN, username, dan password akan diubah menjadi NISN saat mode Terapkan.');
        }

        $ringkasan = [
            'mode' => $terapkan ? 'terapkan' : 'pratinjau',
            'total' => count($rows),
            'diubah' => 0,
            'tetap' => collect($report)->where('status', 'tetap')->count(),
            'gagal' => $gagal,
            'rows' => array_slice($report, 0, 200),
        ];

        if ($gagal > 0) {
            return back()
                ->withErrors(['nisn' => "Import dibatalkan: {$gagal} baris gagal/konflik. Tidak ada username yang diubah. Perbaiki file lalu ulangi."])
                ->with('nisn_report', $ringkasan);
        }

        if (!$terapkan) {
            return back()
                ->with('success', 'Pratinjau selesai: ' . count($rencana) . ' username siap diubah menjadi NISN, '
                    . $ringkasan['tetap'] . ' sudah NISN. Belum ada perubahan. Upload file yang sama dengan mode Terapkan untuk menerapkan.')
                ->with('nisn_report', $ringkasan);
        }

        DB::transaction(function () use ($rencana) {
            foreach ($rencana as $siswaId => $nisn) {
                $siswa = Siswa::find($siswaId);
                if (!$siswa) continue;
                $siswa->update([\App\Models\Siswa::kolomNisn() => $nisn]);
                User::where('id', $siswa->user_id)->where('role', 'siswa')
                    ->update(['username' => $nisn, 'password' => Hash::make($nisn), 'updated_at' => now()]);
                NisnService::tandaiPasswordSelesai((int) $siswa->user_id);
            }
        });

        $ringkasan['diubah'] = count($rencana);

        return back()
            ->with('success', 'Import NISN selesai: ' . count($rencana) . ' NISN, username, dan password login diubah menjadi NISN, '
                . $ringkasan['tetap'] . ' sudah NISN. Nama dan kelas tidak diubah.')
            ->with('nisn_report', $ringkasan);
    }

    /** Baca CSV pemetaan NISN; kembalikan ['rows'=>...] atau ['error'=>...]. */
    private function parseCsvNisn(string $path): array
    {
        $handle = fopen($path, 'r');
        if ($handle === false) {
            return ['error' => 'File tidak bisa dibaca.'];
        }

        $barisPertama = fgets($handle);
        if ($barisPertama === false) {
            fclose($handle);
            return ['error' => 'File kosong.'];
        }
        $pemisah = substr_count($barisPertama, ';') >= substr_count($barisPertama, ',') ? ';' : ',';
        rewind($handle);

        $header = fgetcsv($handle, 0, $pemisah);
        if ($header === false) {
            fclose($handle);
            return ['error' => 'Header CSV tidak terbaca.'];
        }
        $header = array_map(fn ($h) => $this->normalisasiNama(str_replace("\xEF\xBB\xBF", '', (string) $h)), $header);

        $kolom = ['nisn' => null, 'nama' => null, 'nis' => null, 'kelas' => null];
        foreach ($header as $idx => $h) {
            if ($h === 'nisn') {
                $kolom['nisn'] = $idx;
            } elseif (in_array($h, ['nama', 'nama siswa', 'nama lengkap', 'nama lengkap siswa'], true)) {
                $kolom['nama'] = $idx;
            } elseif (in_array($h, ['nis', 'nomor induk', 'no induk'], true)) {
                $kolom['nis'] = $idx;
            } elseif (in_array($h, ['kelas', 'rombel', 'rombongan belajar'], true)) {
                $kolom['kelas'] = $idx;
            }
        }
        if ($kolom['nisn'] === null || ($kolom['nama'] === null && $kolom['nis'] === null)) {
            fclose($handle);
            return ['error' => 'Header wajib memuat kolom nisn dan nama (atau nis). Contoh: nisn;nama;nis;kelas'];
        }

        $rows = [];
        while (($data = fgetcsv($handle, 0, $pemisah)) !== false) {
            $ambil = fn ($idx) => $idx === null ? '' : trim((string) ($data[$idx] ?? ''));
            // NISN dari Excel kadang berbentuk ="0123456789" atau ber-spasi/strip.
            $nisn = preg_replace('/[\s\-]/', '', trim($ambil($kolom['nisn']), " \t\"'="));
            $nama = $ambil($kolom['nama']);
            $nis = trim($ambil($kolom['nis']), " \t\"'=");
            $kelas = $ambil($kolom['kelas']);
            if ($nisn === '' && $nama === '' && $nis === '') {
                continue; // baris kosong
            }
            $rows[] = ['nisn' => $nisn, 'nama' => $nama, 'nis' => $nis, 'kelas' => $kelas];
        }
        fclose($handle);

        if ($rows === []) {
            return ['error' => 'Tidak ada baris data di file.'];
        }

        return ['rows' => $rows];
    }

    private function normalisasiNama(string $nama): string
    {
        $nama = mb_strtolower(trim($nama));
        $nama = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $nama);
        return trim(preg_replace('/\s+/', ' ', $nama));
    }

    private function normalisasiKelas(string $kelas): string
    {
        // "VII-A", "VII A", "7A" dianggap sama.
        $kelas = strtoupper(preg_replace('/[^A-Za-z0-9]+/', '', $kelas));
        return str_replace(['VIII', 'VII', 'IX'], ['8', '7', '9'], $kelas);
    }

    public function importSiswa(Request $request)
    {
        $request->validate([
            'kelas_id' => 'required|exists:kelas,id',
            'file'     => 'required|mimes:csv,txt'
        ]);

        $file = $request->file('file');
        $handle = fopen($file->getPathname(), "r");
        
        $header = fgetcsv($handle, 1000, ";");
        
        $rows = [];
        $nisList = [];
        while (($data = fgetcsv($handle, 1000, ";")) !== FALSE) {
            $nis = trim($data[0] ?? '');
            $nama = trim($data[1] ?? '');
            
            if ($nis && $nama) {
                $rows[] = ['nisn' => $nis, 'nama' => $nama];
                $nisList[] = $nis;
            }
        }
        fclose($handle);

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
            return back()->withErrors(['Gagal mengimpor data: ' . $e->getMessage()]);
        }

        return back()->with('success', "$count data siswa berhasil diimpor!");
    }


    /**
     * Impor JK + TTL siswa cocok per NISN.
     * CSV header: nisn;nama;jenis_kelamin;tempat_lahir;tanggal_lahir;kelas
     * Mode pratinjau (bawaan) hanya laporan; terapkan satu transaksi,
     * satu baris gagal membatalkan semua. Hanya JK/tempat/tanggal lahir diubah.
     */
    public function importDataSiswa(Request $request)
    {
        $request->validate([
            'file' => 'required|file|max:1024',
            'mode' => 'nullable|in:pratinjau,terapkan',
        ]);
        if (!Schema::hasColumn('siswas', 'jenis_kelamin')) {
            return back()->withErrors(['Database belum diperbarui. Jalankan Pembaruan Database di Pengaturan terlebih dahulu.']);
        }
        $mode = $request->input('mode', 'pratinjau');
        $lines = preg_split('/\r\n|\r|\n/', trim(file_get_contents($request->file('file')->getRealPath())));
        $header = array_map(fn ($h) => strtolower(trim($h)), str_getcsv(array_shift($lines), ';'));
        $idx = array_flip($header);
        foreach (['nisn', 'jenis_kelamin', 'tempat_lahir', 'tanggal_lahir'] as $wajib) {
            if (!isset($idx[$wajib])) return back()->withErrors(["Kolom $wajib tidak ada di header CSV."]);
        }
        $kolomNisn = \App\Models\Siswa::kolomNisn();
        $baris = []; $gagal = 0;
        foreach ($lines as $i => $line) {
            if (trim($line) === '') continue;
            $c = str_getcsv($line, ';');
            $nisn = trim($c[$idx['nisn']] ?? '');
            $jk = strtoupper(trim($c[$idx['jenis_kelamin']] ?? ''));
            $tempat = trim($c[$idx['tempat_lahir']] ?? '');
            $tanggal = trim($c[$idx['tanggal_lahir']] ?? '');
            $siswa = preg_match('/^\d{10}$/', $nisn) ? Siswa::where($kolomNisn, $nisn)->first() : null;
            $ok = $siswa && in_array($jk, ['L', 'P'], true) && $tempat !== ''
                && preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal);
            if (!$ok) $gagal++;
            $baris[] = compact('nisn', 'jk', 'tempat', 'tanggal', 'siswa', 'ok');
        }
        $total = count($baris);
        if ($mode === 'terapkan') {
            if ($gagal > 0) {
                return back()->withErrors(["Impor JK/TTL dibatalkan: $gagal dari $total baris gagal cocok. Tidak ada data diubah."]);
            }
            DB::transaction(function () use ($baris) {
                foreach ($baris as $b) {
                    $b['siswa']->update([
                        'jenis_kelamin' => $b['jk'],
                        'tempat_lahir' => $b['tempat'],
                        'tanggal_lahir' => $b['tanggal'],
                    ]);
                }
            });
            return back()->with('success', "Impor JK/TTL selesai: $total siswa diperbarui (NISN, Nama, JK, TTL).");
        }
        return back()->with('success', "Pratinjau JK/TTL: total $total baris, siap " . ($total - $gagal) . ", gagal $gagal. Belum ada data diubah.");
    }

    public function exportSiswa(Request $request)
    {
        $kelas_id = $request->kelas_id;
        if (!$kelas_id) return back()->withErrors(['Kelas harus dipilih untuk export!']);

        $kelas = Kelas::findOrFail($kelas_id);
        $siswas = Siswa::where('kelas_id', $kelas_id)->with('user')->orderBy(\App\Models\Siswa::kolomNisn())->get();

        $filename = 'data_siswa_' . str_replace(' ', '_', $kelas->nama_kelas) . '.csv';
        $columns = ['No', 'NISN', 'Nama Lengkap', 'JK', 'TTL', 'Username', 'Email', 'Kelas', 'Tingkat', 'Terdaftar'];

        $callback = function () use ($siswas, $columns, $kelas) {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($file, $columns, ';');
            foreach ($siswas as $index => $siswa) {
                fputcsv($file, [
                    $index + 1,
                    $siswa->nisn,
                    $siswa->user->name ?? '',
                    $siswa->jenis_kelamin ?? '',
                    $siswa->ttl ?? '',
                    $siswa->user->username ?? '-',
                    $siswa->user->email ?? '-',
                    $kelas->nama_kelas,
                    $kelas->tingkat ?? '-',
                    $siswa->created_at ? $siswa->created_at->translatedFormat('d F Y') : '-',
                ], ';');
            }
            fclose($file);
        };

        return response()->stream($callback, 200, Laporan::csvHeaders($filename));
    }

    /** Laporan admin sederhana: kehadiran per kelas + guru belum presensi/jurnal hari ini. */
    public function laporan(Request $request)
    {
        $periode_id = $request->input('periode_id') === 'semua'
            ? null
            : ($request->input('periode_id') ? (int) $request->input('periode_id') : PeriodeAkademik::aktifId());
        [$rentangMulai, $rentangSelesai, $rentangLabel] = Laporan::rentang($request);
        $daftar_periode = PeriodeAkademik::orderByDesc('tahun_ajaran')->orderBy('semester')->get();
        $periodeLabel = Laporan::labelPeriode($periode_id);
        $cetak = $request->boolean('cetak');
        $today = now()->toDateString();

        // Kehadiran per kelas pada periode/rentang terpilih.
        $cnt = fn ($status) => function ($q) use ($status, $periode_id, $rentangMulai, $rentangSelesai) {
            $q->join('siswas', 'absensis.siswa_id', '=', 'siswas.id')
                ->where('absensis.status', $status)
                ->whereColumn('siswas.kelas_id', 'kelas.id');
            if ($periode_id) $q->where('absensis.periode_id', $periode_id);
            Laporan::terapkanRentang($q, 'absensis.tanggal', $rentangMulai, $rentangSelesai);
        };
        $kelasList = Kelas::orderBy('nama_kelas')
            ->withCount('siswas')
            ->select('kelas.*')
            ->selectSub(fn ($q) => $cnt('hadir')($q->from('absensis')->selectRaw('count(*)')), 'hadir_count')
            ->selectSub(fn ($q) => $cnt('sakit')($q->from('absensis')->selectRaw('count(*)')), 'sakit_count')
            ->selectSub(fn ($q) => $cnt('izin')($q->from('absensis')->selectRaw('count(*)')), 'izin_count')
            ->selectSub(fn ($q) => $cnt('dispen')($q->from('absensis')->selectRaw('count(*)')), 'dispen_count')
            ->selectSub(fn ($q) => $cnt('alpha')($q->from('absensis')->selectRaw('count(*)')), 'alpha_count')
            ->get();

        // Guru yang kelas ampuannya belum presensi / belum jurnal hari ini.
        $kelasSudahPresensi = Absensi::where('tanggal', $today)
            ->join('siswas', 'absensis.siswa_id', '=', 'siswas.id')
            ->distinct()->pluck('siswas.kelas_id')->map(fn ($i) => (int) $i)->all();
        $kelasSudahJurnal = Schema::hasTable('jurnal_mengajars')
            ? JurnalMengajar::where('tanggal', $today)->distinct()->pluck('kelas_id')->map(fn ($i) => (int) $i)->all()
            : [];

        $guruBelum = User::where('role', 'guru')->with('kelasMengajar')->orderBy('name')->get()
            ->map(function ($guru) use ($kelasSudahPresensi, $kelasSudahJurnal) {
                $guru->kelas_belum_presensi = $guru->kelasMengajar
                    ->reject(fn ($k) => in_array((int) $k->id, $kelasSudahPresensi, true))->values();
                $guru->kelas_belum_jurnal = $guru->kelasMengajar
                    ->reject(fn ($k) => in_array((int) $k->id, $kelasSudahJurnal, true))->values();
                return $guru;
            })
            ->filter(fn ($g) => $g->kelas_belum_presensi->isNotEmpty() || $g->kelas_belum_jurnal->isNotEmpty())
            ->values();

        return view('admin.laporan', compact(
            'kelasList', 'guruBelum', 'daftar_periode', 'periode_id', 'periodeLabel', 'rentangLabel', 'cetak'
        ));
    }

    // ==========================================
    // PENGATURAN WEBSITE
    // ==========================================
    public function pengaturan()
    {
        $settings = Setting::pluck('value', 'key')->toArray();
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
        $pembaruan_perlu = !$periode_tabel_ada || !$nisn_kolom_ada || !$jk_kolom_ada || $nisn_belum_selaras || $sisa_password_nisn > 0;
        return view('admin.pengaturan', compact('settings', 'daftar_periode', 'periode_aktif', 'periode_tabel_ada', 'nisn_kolom_ada', 'pembaruan_perlu', 'sisa_password_nisn'));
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
            $oldLogo = Setting::where('key', 'app_logo')->first();
            if ($oldLogo && $oldLogo->value && !str_starts_with($oldLogo->value, 'data:image')) {
                \App\Services\FileStorageService::delete($oldLogo->value, 'logo');
            }

            $logoFileName = \App\Services\FileStorageService::upload($request->file('app_logo'), 'logo');

            Setting::updateOrCreate(
                ['key' => 'app_logo'],
                ['value' => $logoFileName]
            );
            \Illuminate\Support\Facades\Cache::forget('app_settings');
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

        \Illuminate\Support\Facades\Cache::forget('app_settings');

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

        return back()->with('success', 'Pengaturan komentar berhasil diperbarui!');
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
        return back()->with('success', 'Komentar siswa berhasil dihapus!');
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
            'konten' => 'required',
            'gambar.*' => 'image|mimes:jpeg,png,jpg,gif|max:5120'
        ]);

        $gambarPaths = [];
        if ($request->hasFile('gambar')) {
            foreach ($request->file('gambar') as $file) {
                $gambarPaths[] = FileStorageService::upload($file, 'artikels');
            }
        }

        Artikel::create([
            'judul' => $request->judul,
            'konten' => $request->konten,
            'gambar' => !empty($gambarPaths) ? $gambarPaths : null
        ]);

        return back()->with('success', 'Artikel berhasil diterbitkan!');
    }

    public function updateArtikel(Request $request, $id)
    {
        $request->validate([
            'judul' => 'required|string|max:255',
            'konten' => 'required',
            'gambar.*' => 'image|mimes:jpeg,png,jpg,gif|max:5120'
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
        $artikel->delete();

        return back()->with('success', 'Artikel berhasil dihapus!');
    }
}
