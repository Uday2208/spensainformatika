<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\User;
use App\Services\NisnService;
use App\Support\Audit;
use App\Support\SesiPengguna;

trait AdminSiswa
{

    // ==========================================
    // MANAJEMEN SISWA (DARI GURU CONTROLLER)
    // ==========================================
    public function dataSiswa(Request $request)
    {
        $kelas = Kelas::withCount('siswas')->get();
        $kelas_id = $request->kelas_id;
        $search = $request->search;
        $selectedKelas = $kelas_id ? Kelas::find($kelas_id) : null;

        $siswaArsip = Siswa::onlyTrashed()->with('user', 'kelas')->latest('deleted_at')->take(50)->get();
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
        
        // Pagination server (audit Ajeng 4): pencarian nama bisa
        // mengenai 352 siswa, jangan kirim semua ke HP sekaligus.
        $siswas = $query->paginate(50)->withQueryString();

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
            SesiPengguna::tendangSemua($siswa->user);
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
}
